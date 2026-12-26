<?php

namespace App\Actions\Catalog;

use App\Enums\ProductSort;
use App\Models\Product;
use App\Services\CatalogCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @phpstan-type StoreProduct array{id: int, name: string, slug: string, image_url: string|null, min_price_cents: int, max_price_cents: int, is_on_sale: bool, is_in_stock: bool}
 * @phpstan-type StoreProductPage array{items: list<StoreProduct>, total: int}
 */
class ListStoreProducts
{
    public const int PER_PAGE = 12;

    /**
     * Pages after this one are rarely opened, and page numbers come from the
     * URL, so caching them all would let anyone fill the cache.
     */
    protected const int LAST_CACHED_PAGE = 10;

    /**
     * Search text is split into words, and words after this many are ignored.
     */
    protected const int MAX_SEARCH_WORDS = 10;

    public function __construct(
        protected CatalogCache $cache,
        protected ListStoreCategories $listStoreCategories,
    ) {}

    /**
     * List one page of the products customers can see.
     *
     * Searches are not cached, because there is no limit to their number.
     *
     * @param  int|null  $categoryId  Only products in this category or nested under it.
     * @return StoreProductPage
     */
    public function handle(string $search = '', ?int $categoryId = null, ProductSort $sort = ProductSort::Newest, int $page = 1): array
    {
        $list = fn (): array => $this->list($search, $categoryId, $sort, $page);

        if ($search !== '' || $page > self::LAST_CACHED_PAGE) {
            return $list();
        }

        return $this->cache->remember(
            sprintf('products:list:%s:%s:%d', $categoryId ?? 'all', $sort->value, $page),
            $list,
        );
    }

    /**
     * @return StoreProductPage
     */
    protected function list(string $search, ?int $categoryId, ProductSort $sort, int $page): array
    {
        $query = Product::query()->visibleIn($this->categoryIdsWithin($categoryId));

        $this->search($query, $search);

        $total = $query->count();

        $products = $query
            ->with(['images' => fn (HasMany $images) => $images->limit(1)])
            ->withMin('activeSkus as min_price_cents', 'price_cents')
            ->withMax('activeSkus as max_price_cents', 'price_cents')
            ->withExists([
                'activeSkus as is_on_sale' => fn (Builder $skus) => $skus->whereNotNull('compare_at_price_cents'),
                'activeSkus as is_in_stock' => fn (Builder $skus) => $skus->where('stock', '>', 0),
            ])
            ->when($sort === ProductSort::PriceLowToHigh, fn (Builder $query) => $query->orderBy('min_price_cents'))
            ->when($sort === ProductSort::PriceHighToLow, fn (Builder $query) => $query->orderByDesc('min_price_cents'))
            ->latest()
            ->latest('id')
            ->forPage($page, self::PER_PAGE)
            ->get();

        return [
            'items' => array_values($products->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'image_url' => $product->images->first()?->url(),
                'min_price_cents' => (int) $product->getAttribute('min_price_cents'),
                'max_price_cents' => (int) $product->getAttribute('max_price_cents'),
                'is_on_sale' => (bool) $product->getAttribute('is_on_sale'),
                'is_in_stock' => (bool) $product->getAttribute('is_in_stock'),
            ])->all()),
            'total' => $total,
        ];
    }

    /**
     * Get the IDs of the visible categories, limited to one and everything
     * nested under it when an ID is given.
     *
     * @return list<int>
     */
    protected function categoryIdsWithin(?int $categoryId): array
    {
        $ids = [];

        // Parents come before their children, so one pass finds every level.
        foreach ($this->listStoreCategories->handle() as $category) {
            if ($categoryId === null || $category['id'] === $categoryId || in_array($category['parent_id'], $ids, true)) {
                $ids[] = $category['id'];
            }
        }

        return $ids;
    }

    /**
     * Match products whose name or description contains every word.
     *
     * The escape character is explicit because SQLite has no default one.
     *
     * @param  Builder<Product>  $query
     */
    protected function search(Builder $query, string $search): void
    {
        $words = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach (array_slice($words, 0, self::MAX_SEARCH_WORDS) as $word) {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word).'%';

            $query->where(fn (Builder $query) => $query
                ->whereRaw("lower(name) like lower(?) escape '!'", [$pattern])
                ->orWhereRaw("lower(description) like lower(?) escape '!'", [$pattern]));
        }
    }
}
