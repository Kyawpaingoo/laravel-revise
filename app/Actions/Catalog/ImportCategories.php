<?php

namespace App\Actions\Catalog;

use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Models\Category;
use App\Services\CatalogCache;
use App\Support\ImportErrors;
use App\Support\ImportValue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type CategoryData array{name: string, slug: string, parent_slug: string|null, position: int, is_active: bool}
 * @phpstan-type CategoryImport array{created: int, skipped: list<string>}
 */
class ImportCategories
{
    /**
     * The headings of the sheet by column key.
     */
    public const array COLUMNS = [
        'name' => 'Name',
        'slug' => 'Slug',
        'parent_slug' => 'Parent slug',
        'position' => 'Position',
        'is_active' => 'Active',
    ];

    public const array REQUIRED_COLUMNS = ['name', 'slug', 'parent_slug'];

    public function __construct(
        protected CreateCategory $createCategory,
        protected CatalogCache $cache,
    ) {}

    /**
     * Create the categories in the rows, or none of them if any row is wrong.
     *
     * Categories whose slug exists are skipped. Parents can be anywhere in the
     * file or exist already.
     *
     * @param  array<int, array<string, string|null>>  $rows  By row number.
     * @return CategoryImport
     *
     * @throws ValidationException
     */
    public function handle(array $rows): array
    {
        $errors = new ImportErrors;

        /** @var array<string, int> $ids */
        $ids = Category::query()->pluck('id', 'slug')->all();
        $skipped = [];
        $pending = [];
        $rowBySlug = [];

        foreach ($rows as $number => $row) {
            $slug = $row['slug'] ?? Str::slug($row['name'] ?? '');

            if ($slug !== '' && isset($ids[$slug])) {
                $skipped[] = $slug;

                continue;
            }

            $this->validate($number, [...$row, 'slug' => $slug], $errors);

            if (isset($rowBySlug[$slug])) {
                $errors->add($number, __('Row :row already has the slug ":slug".', ['row' => $rowBySlug[$slug], 'slug' => $slug]));
            } elseif ($slug !== '') {
                $rowBySlug[$slug] = $number;
            }

            $pending[$number] = [
                'name' => (string) $row['name'],
                'slug' => $slug,
                'parent_slug' => $row['parent_slug'],
                'position' => ImportValue::integer($row['position'] ?? '0') ?? 0,
                'is_active' => ImportValue::boolean($row['is_active'] ?? 'yes') ?? true,
            ];
        }

        foreach ($pending as $number => $row) {
            if ($row['parent_slug'] !== null && ! isset($ids[$row['parent_slug']]) && ! isset($rowBySlug[$row['parent_slug']])) {
                $errors->add($number, __('There is no category with the slug ":slug".', ['slug' => $row['parent_slug']]));
            }
        }

        $ordered = $this->parentsFirst($pending, $rowBySlug, $errors);
        $errors->throwIfAny();

        try {
            // Every saved model would clear the cache, so it is cleared once.
            Model::withoutEvents(fn () => DB::transaction(function () use ($ordered, $ids): void {
                foreach ($ordered as $row) {
                    $ids[$row['slug']] = $this->createCategory->handle([
                        'name' => $row['name'],
                        'slug' => $row['slug'],
                        'parent_id' => $row['parent_slug'] === null ? null : $ids[$row['parent_slug']],
                        'position' => $row['position'],
                        'is_active' => $row['is_active'],
                    ])->id;
                }
            }));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'file' => __('Nothing was imported, because the catalog changed in the meantime. Upload the file again.'),
            ]);
        }

        $this->cache->flush();

        return ['created' => count($ordered), 'skipped' => $skipped];
    }

    /**
     * @param  array<string, string|null>  $row
     */
    protected function validate(int $number, array $row, ImportErrors $errors): void
    {
        $validator = Validator::make($row, [
            'name' => ['required', 'max:255'],
            'slug' => ['exclude_without:name', 'required', 'max:255', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'],
        ], [
            ...(new StoreCategoryRequest)->messages(),
            'slug.required' => __('Enter a slug, because none can be made from this name.'),
        ]);

        foreach ($validator->errors()->all() as $message) {
            $errors->add($number, $message);
        }

        $position = ImportValue::integer($row['position'] ?? '0');

        if ($position === null || $position > 2147483647) {
            $errors->add($number, __('The position must be a whole number from 0.'));
        }

        if (ImportValue::boolean($row['is_active'] ?? 'yes') === null) {
            $errors->add($number, __('Active must be Yes or No.'));
        }
    }

    /**
     * Order the rows so that parents are created before their children.
     *
     * @param  array<int, CategoryData>  $pending
     * @param  array<string, int>  $rowBySlug
     * @return list<CategoryData>
     */
    protected function parentsFirst(array $pending, array $rowBySlug, ImportErrors $errors): array
    {
        $depths = [];

        foreach ($pending as $number => $row) {
            $seen = [];
            $current = $number;

            while ($current !== null && ! isset($seen[$current])) {
                $seen[$current] = true;
                $current = $rowBySlug[$pending[$current]['parent_slug'] ?? ''] ?? null;
            }

            if ($current !== null) {
                $errors->add($number, __('The parent categories form a loop.'));
            }

            $depths[$number] = count($seen);
        }

        asort($depths);

        return array_map(fn (int $number): array => $pending[$number], array_keys($depths));
    }
}
