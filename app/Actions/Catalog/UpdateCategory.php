<?php

namespace App\Actions\Catalog;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UpdateCategory
{
    public function __construct(
        protected GenerateUniqueSlug $generateUniqueSlug,
        protected ListCategoryTree $listCategoryTree,
    ) {}

    /**
     * Update a category, rebuilding its slug from the name when none is given.
     *
     * Every category row is locked while the parent is checked, so two moves at
     * the same time cannot nest categories under each other.
     *
     * @param  array{name: string, slug: string|null, parent_id: int|null, position: int, is_active: bool}  $attributes
     *
     * @throws ValidationException
     */
    public function handle(Category $category, array $attributes): Category
    {
        $attributes['slug'] ??= $this->slugFor($category, $attributes['name']);

        return DB::transaction(function () use ($category, $attributes): Category {
            Category::query()->orderBy('id')->lockForUpdate()->pluck('id');

            $this->ensureParentIsAllowed($category, $attributes['parent_id']);

            $category->update($attributes);

            return $category;
        });
    }

    /**
     * Reject a parent that is the category itself or nested under it.
     *
     * @throws ValidationException
     */
    protected function ensureParentIsAllowed(Category $category, ?int $parentId): void
    {
        if ($parentId === null) {
            return;
        }

        $allowedParentIds = array_map(
            fn (array $row): int => $row['category']->id,
            $this->listCategoryTree->handle($category),
        );

        if (! in_array($parentId, $allowedParentIds, true)) {
            throw ValidationException::withMessages([
                'parent_id' => __('A category cannot be moved under itself or one of its subcategories.'),
            ]);
        }
    }

    /**
     * Keep the current slug when it already comes from the name, because the
     * generator would count it as taken and number it again.
     */
    protected function slugFor(Category $category, string $name): string
    {
        $base = Str::slug($name);

        if ($base === '' || preg_match('/\A'.preg_quote($base, '/').'(?:-\d+)?\z/', $category->slug) === 1) {
            return $category->slug;
        }

        return $this->generateUniqueSlug->handle(Category::class, $name);
    }
}
