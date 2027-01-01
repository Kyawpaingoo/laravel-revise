<?php

namespace App\Actions\Catalog;

use App\Enums\ProductStatus;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductOptionsRequest;
use App\Http\Requests\Admin\UpdateSkuRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOptionValue;
use App\Models\Sku;
use App\Models\User;
use App\Services\CatalogCache;
use App\Support\ImportErrors;
use App\Support\ImportValue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type SheetRow array<string, string|null>
 * @phpstan-type SkuData array{code: string, price_cents: int, compare_at_price_cents: int|null, stock: int, is_active: bool, values: list<string>}
 * @phpstan-type ProductData array{name: string, slug: string, category_id: int, description: string|null, status: ProductStatus, options: list<string>, skus: list<SkuData>}
 * @phpstan-type ProductImport array{created: int, skus: int, skipped: list<string>}
 */
class ImportProducts
{
    /**
     * The headings of the sheet by column key.
     */
    public const array COLUMNS = [
        'name' => 'Product name',
        'slug' => 'Product slug',
        'category_slug' => 'Category slug',
        'description' => 'Description',
        'status' => 'Status',
        'option_1' => 'Option 1 name',
        'value_1' => 'Option 1 value',
        'option_2' => 'Option 2 name',
        'value_2' => 'Option 2 value',
        'option_3' => 'Option 3 name',
        'value_3' => 'Option 3 value',
        'code' => 'SKU code',
        'price' => 'Price (MMK)',
        'compare_at_price' => 'Compare-at price (MMK)',
        'stock' => 'Stock',
        'is_active' => 'SKU active',
    ];

    public const array REQUIRED_COLUMNS = ['name', 'slug', 'category_slug', 'code', 'price', 'stock'];

    protected const array PRODUCT_COLUMNS = ['name', 'category_slug', 'description', 'status'];

    protected const array SKU_COLUMNS = ['value_1', 'value_2', 'value_3', 'price', 'compare_at_price', 'stock', 'is_active'];

    public function __construct(
        protected CreateProduct $createProduct,
        protected SaveProductOptions $saveProductOptions,
        protected CatalogCache $cache,
    ) {}

    /**
     * Create the products in the rows with their options and SKUs, or none of
     * them if any row is wrong.
     *
     * Each row is one SKU, and rows with the same slug are one product. Products
     * whose slug exists and SKUs whose code exists are skipped.
     *
     * @param  array<int, SheetRow>  $rows  By row number.
     * @return ProductImport
     *
     * @throws ValidationException
     */
    public function handle(array $rows, User $user): array
    {
        $errors = new ImportErrors;
        $skipped = [];
        $products = [];

        /** @var array<string, int> $categoryIds */
        $categoryIds = Category::query()->pluck('id', 'slug')->all();
        $productSlugs = Product::withTrashed()->pluck('id', 'slug')->all();
        $skuCodes = Sku::query()->pluck('id', 'code')->mapWithKeys(fn (int $id, string $code): array => [Str::upper($code) => $id])->all();
        $rowByCode = [];

        foreach ($this->groupByProduct($rows, $errors) as $slug => $group) {
            if (isset($productSlugs[$slug])) {
                $skipped[] = (string) $slug;

                continue;
            }

            $newRows = [];

            foreach ($group as $number => $row) {
                $code = $row['code'] === null ? null : Str::upper($row['code']);

                if ($code !== null && isset($skuCodes[$code])) {
                    $skipped[] = $code;

                    continue;
                }

                if ($code !== null && isset($rowByCode[$code])) {
                    $errors->add($number, __('Row :row already has the SKU code ":code".', ['row' => $rowByCode[$code], 'code' => $code]));
                }

                $rowByCode[$code ?? ''] ??= $number;
                $newRows[$number] = [...$row, 'code' => $code];
            }

            if ($newRows !== []) {
                $products[] = $this->readProduct((string) $slug, $group, $newRows, $categoryIds, $errors);
            }
        }

        $errors->throwIfAny();
        $products = array_values(array_filter($products));

        try {
            // Every saved model would clear the cache, so it is cleared once.
            Model::withoutEvents(fn () => DB::transaction(function () use ($products): void {
                foreach ($products as $product) {
                    $this->create($product);
                }
            }));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'file' => __('Nothing was imported, because the catalog changed in the meantime. Upload the file again.'),
            ]);
        }

        $this->cache->flush();

        $result = [
            'created' => count($products),
            'skus' => array_sum(array_map(fn (array $product): int => count($product['skus']), $products)),
            'skipped' => $skipped,
        ];

        Log::info('Products imported.', [
            'user_id' => $user->id,
            'products' => $result['created'],
            'skus' => $result['skus'],
            'skipped' => count($skipped),
        ]);

        return $result;
    }

    /**
     * @param  array<int, SheetRow>  $rows
     * @return array<string, non-empty-array<int, SheetRow>>
     */
    protected function groupByProduct(array $rows, ImportErrors $errors): array
    {
        $groups = [];

        foreach ($rows as $number => $row) {
            $slug = $row['slug'] ?? Str::slug($row['name'] ?? '');

            if ($slug === '') {
                $errors->add($number, $row['name'] === null
                    ? __('Enter the product name and slug.')
                    : __('Enter a slug, because none can be made from this name.'));

                continue;
            }

            $groups[$slug][$number] = $row;
        }

        return $groups;
    }

    /**
     * Read a product from its rows, or add what is wrong and return null.
     *
     * @param  non-empty-array<int, SheetRow>  $group  All rows of the product.
     * @param  non-empty-array<int, SheetRow>  $newRows  The rows whose SKU does not exist.
     * @param  array<string, int>  $categoryIds
     * @return ProductData|null
     */
    protected function readProduct(string $slug, array $group, array $newRows, array $categoryIds, ImportErrors $errors): ?array
    {
        $firstNumber = array_key_first($group);
        $first = $group[$firstNumber];

        $validator = Validator::make([...$first, 'slug' => $slug], [
            'name' => ['required', 'max:255'],
            'slug' => ['max:255', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'],
            'category_slug' => ['required'],
            'description' => ['nullable', 'max:10000'],
        ], (new StoreProductRequest)->messages(), ['name' => __('product name')]);

        foreach ($validator->errors()->all() as $message) {
            $errors->add($firstNumber, $message);
        }

        $categoryId = $categoryIds[$first['category_slug'] ?? ''] ?? null;

        if ($first['category_slug'] !== null && $categoryId === null) {
            $errors->add($firstNumber, __('There is no category with the slug ":slug". Create or import it first.', ['slug' => $first['category_slug']]));
        }

        $status = ProductStatus::tryFrom(Str::lower($first['status'] ?? ProductStatus::Draft->value));

        if ($status === null) {
            $errors->add($firstNumber, __('The status must be Draft or Active.'));
        }

        foreach ($group as $number => $row) {
            foreach (self::PRODUCT_COLUMNS as $column) {
                if ($row[$column] !== null && $row[$column] !== $first[$column]) {
                    $errors->add($number, __('":column" differs from row :row, which is the same product.', ['column' => self::COLUMNS[$column], 'row' => $firstNumber]));
                }
            }
        }

        $options = $this->readOptions($firstNumber, $first, $errors);
        $skus = $this->readSkus($newRows, $first, $options, $errors);

        if ($categoryId === null || $status === null) {
            return null;
        }

        return [
            'name' => (string) $first['name'],
            'slug' => $slug,
            'category_id' => $categoryId,
            'description' => $first['description'],
            'status' => $status,
            'options' => array_values($options),
            'skus' => $skus,
        ];
    }

    /**
     * Get the option names of a product by their place in the sheet.
     *
     * @param  SheetRow  $first
     * @return array<int, string>
     */
    protected function readOptions(int $number, array $first, ImportErrors $errors): array
    {
        $options = [];

        for ($place = 1; $place <= UpdateProductOptionsRequest::MAX_OPTIONS; $place++) {
            $name = $first["option_$place"];

            if ($name === null) {
                continue;
            }

            if (mb_strlen($name) > 255) {
                $errors->add($number, __('Option names can have at most 255 characters.'));
            }

            if (in_array(Str::lower($name), array_map(Str::lower(...), $options), true)) {
                $errors->add($number, __('The option ":name" is there twice.', ['name' => $name]));
            }

            $options[$place] = $name;
        }

        return $options;
    }

    /**
     * @param  non-empty-array<int, SheetRow>  $rows
     * @param  SheetRow  $first
     * @param  array<int, string>  $options
     * @return list<SkuData>
     */
    protected function readSkus(array $rows, array $first, array $options, ImportErrors $errors): array
    {
        $skus = [];
        $rowByCombination = [];

        /** @var array<int, array<string, string>> $labels The first spelling of each value, by option place and lowercase value. */
        $labels = [];

        foreach ($rows as $number => $row) {
            if (count($rows) === 1 && $row['code'] === null && $options === [] && $this->hasNoSkuData($row)) {
                return [];
            }

            $values = [];

            for ($place = 1; $place <= UpdateProductOptionsRequest::MAX_OPTIONS; $place++) {
                $value = $row["value_$place"];

                if ($row["option_$place"] !== null && $row["option_$place"] !== $first["option_$place"]) {
                    $errors->add($number, __('"Option :place name" differs from the first row of the product.', ['place' => $place]));
                } elseif (isset($options[$place]) && $value === null) {
                    $errors->add($number, __('Enter a value for the option ":name".', ['name' => $options[$place]]));
                } elseif (! isset($options[$place]) && $value !== null) {
                    $errors->add($number, __('Enter "Option :place name" in the first row of the product.', ['place' => $place]));
                } elseif ($value !== null && mb_strlen($value) > 255) {
                    $errors->add($number, __('Option values can have at most 255 characters.'));
                } elseif ($value !== null) {
                    $values[] = $labels[$place][Str::lower($value)] ??= $value;
                }
            }

            $combination = Str::lower((string) json_encode($values));

            if (count($values) === count($options)) {
                if (isset($rowByCombination[$combination])) {
                    $errors->add($number, $options === []
                        ? __('The product is already in row :row. Add options to give it several SKUs.', ['row' => $rowByCombination[$combination]])
                        : __('Row :row already has these option values.', ['row' => $rowByCombination[$combination]]));
                }

                $rowByCombination[$combination] ??= $number;
            }

            $sku = $this->readSku($number, $row, $errors);

            if ($sku !== null) {
                $skus[] = [...$sku, 'values' => $values];
            }
        }

        $this->checkOptionLimits(array_key_first($rows), $labels, $errors);

        return $skus;
    }

    /**
     * @param  SheetRow  $row
     * @return array{code: string, price_cents: int, compare_at_price_cents: int|null, stock: int, is_active: bool}|null
     */
    protected function readSku(int $number, array $row, ImportErrors $errors): ?array
    {
        $price = ImportValue::cents($row['price'] ?? '');
        $compareAtPrice = ImportValue::cents($row['compare_at_price'] ?? '');
        $stock = ImportValue::integer($row['stock'] ?? '');
        $isActive = ImportValue::boolean($row['is_active'] ?? 'yes');
        $messages = [];

        if ($price === null) {
            $messages[] = __('Enter the price as an amount, such as 39000 or 39000.50.');
        }

        if ($row['compare_at_price'] !== null && $compareAtPrice === null) {
            $messages[] = __('Enter the compare-at price as an amount, such as 39000 or 39000.50.');
        }

        if ($stock === null || $stock > UpdateSkuRequest::MAX_STOCK) {
            $messages[] = __('The stock must be a whole number from 0 to :max.', ['max' => number_format(UpdateSkuRequest::MAX_STOCK)]);
        }

        if ($isActive === null) {
            $messages[] = __('SKU active must be Yes or No.');
        } elseif ($isActive && $price === 0) {
            $messages[] = __('An active SKU needs a price above zero.');
        }

        $skuRequest = new UpdateSkuRequest;
        $validator = Validator::make(
            ['code' => $row['code'], 'price_cents' => $price, 'compare_at_price_cents' => $compareAtPrice],
            [
                'code' => ['required', 'max:255', 'regex:/\A[A-Z0-9][A-Z0-9._-]*\z/'],
                'price_cents' => ['nullable', 'integer', 'max:'.UpdateSkuRequest::MAX_PRICE_CENTS],
                'compare_at_price_cents' => ['nullable', 'integer', 'max:'.UpdateSkuRequest::MAX_PRICE_CENTS, ...($price === null ? [] : ['gt:price_cents'])],
            ],
            [...$skuRequest->messages(), 'code.required' => __('Enter the SKU code.')],
            $skuRequest->attributes(),
        );

        foreach ([...$messages, ...$validator->errors()->all()] as $message) {
            $errors->add($number, $message);
        }

        if ($row['code'] === null || $price === null || $stock === null || $isActive === null) {
            return null;
        }

        return [
            'code' => $row['code'],
            'price_cents' => $price,
            'compare_at_price_cents' => $compareAtPrice,
            'stock' => $stock,
            'is_active' => $isActive,
        ];
    }

    /**
     * @param  SheetRow  $row
     */
    protected function hasNoSkuData(array $row): bool
    {
        foreach (self::SKU_COLUMNS as $column) {
            if ($row[$column] !== null) {
                return false;
            }
        }

        return true;
    }

    /**
     * Keep to the limits of the options form, so that the product can be edited.
     *
     * @param  array<int, array<string, string>>  $labels
     */
    protected function checkOptionLimits(int $number, array $labels, ImportErrors $errors): void
    {
        $counts = array_map(count(...), $labels);

        if ($counts !== [] && max($counts) > UpdateProductOptionsRequest::MAX_VALUES) {
            $errors->add($number, __('An option can have at most :max values.', ['max' => UpdateProductOptionsRequest::MAX_VALUES]));
        }

        if (array_product($counts) > UpdateProductOptionsRequest::MAX_COMBINATIONS) {
            $errors->add($number, __('These options make :count combinations. The most a product can have is :max.', [
                'count' => array_product($counts),
                'max' => UpdateProductOptionsRequest::MAX_COMBINATIONS,
            ]));
        }
    }

    /**
     * @param  ProductData  $data
     */
    protected function create(array $data): void
    {
        $product = $this->createProduct->handle($data['name'], $data['category_id'], $data['slug'], $data['description']);

        $this->saveProductOptions->handle($product, array_map(fn (int $index): array => [
            'id' => null,
            'name' => $data['options'][$index],
            'values' => array_map(
                fn (string $value): array => ['id' => null, 'value' => $value],
                array_values(array_unique(array_map(fn (array $sku): string => $sku['values'][$index], $data['skus']))),
            ),
        ], array_keys($data['options'])));

        $options = $product->options()->with('values')->get();

        foreach ($data['skus'] as $sku) {
            $product->skus()->create(Arr::except($sku, 'values'))->optionValues()->attach(array_map(
                fn (string $label, int $index): int => $options[$index]->values->firstOrFail(fn (ProductOptionValue $value): bool => $value->value === $label)->id,
                $sku['values'],
                array_keys($sku['values']),
            ));
        }

        $product->update(['status' => $data['status']]);
    }
}
