<?php

namespace App\Actions\Catalog;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\Sku;
use App\Services\CatalogCache;

/**
 * @phpstan-type StoreProductDetail array{
 *     id: int,
 *     name: string,
 *     slug: string,
 *     description: string|null,
 *     categories: list<array{id: int, name: string, slug: string}>,
 *     images: list<array{id: int, url: string}>,
 *     options: list<array{id: int, name: string, values: list<array{id: int, value: string}>}>,
 *     skus: list<array{id: int, price_cents: int, compare_at_price_cents: int|null, stock: int, option_value_ids: list<int>}>,
 * }
 */
class FindStoreProduct
{
    public function __construct(
        protected CatalogCache $cache,
        protected ListStoreCategories $listStoreCategories,
    ) {}

    /**
     * Find a product customers can see, with everything its page shows.
     *
     * Inactive SKUs are left out, and so are option values only they use.
     *
     * @return StoreProductDetail|null
     */
    public function handle(string $slug): ?array
    {
        return $this->cache->remember('products:detail:'.hash('xxh128', $slug), fn (): ?array => $this->find($slug));
    }

    /**
     * @return StoreProductDetail|null
     */
    protected function find(string $slug): ?array
    {
        $categories = array_column($this->listStoreCategories->handle(), null, 'id');

        $product = Product::query()
            ->visibleIn(array_keys($categories))
            ->where('slug', $slug)
            ->with(['images', 'options.values', 'activeSkus.optionValues'])
            ->first();

        if ($product === null) {
            return null;
        }

        $skus = $product->activeSkus;
        $usedValueIds = $skus->flatMap(fn (Sku $sku) => $sku->optionValues->modelKeys())->flip();

        $categoryPath = [];
        $category = $categories[$product->category_id] ?? null;

        while ($category !== null) {
            array_unshift($categoryPath, [
                'id' => $category['id'],
                'name' => $category['name'],
                'slug' => $category['slug'],
            ]);
            $category = $categories[$category['parent_id'] ?? 0] ?? null;
        }

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'description' => $product->description,
            'categories' => $categoryPath,
            'images' => array_values($product->images->map(fn (ProductImage $image): array => [
                'id' => $image->id,
                'url' => $image->url(),
            ])->all()),
            'options' => array_values($product->options->map(fn (ProductOption $option): array => [
                'id' => $option->id,
                'name' => $option->name,
                'values' => array_values($option->values
                    ->filter(fn (ProductOptionValue $value): bool => $usedValueIds->has($value->id))
                    ->map(fn (ProductOptionValue $value): array => [
                        'id' => $value->id,
                        'value' => $value->value,
                    ])->all()),
            ])->reject(fn (array $option): bool => $option['values'] === [])->all()),
            'skus' => array_values($skus->map(fn (Sku $sku): array => [
                'id' => $sku->id,
                'price_cents' => $sku->price_cents,
                'compare_at_price_cents' => $sku->compare_at_price_cents,
                'stock' => $sku->stock,
                'option_value_ids' => array_values($sku->optionValues->map(fn (ProductOptionValue $value): int => $value->id)->all()),
            ])->all()),
        ];
    }
}
