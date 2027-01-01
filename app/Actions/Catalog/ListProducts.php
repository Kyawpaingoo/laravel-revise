<?php

namespace App\Actions\Catalog;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sku;
use App\Support\ListSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Pagination\LengthAwarePaginator;

class ListProducts
{
    public const array SORTABLE = ['name', 'category_name', 'status', 'skus_count', 'total_stock', 'created_at'];

    /**
     * List products for the admin, newest first unless a sort
     * is given, with what a list row shows:
     * the category, the first image, the number of SKUs and their total stock.
     *
     * @param  list<int>|null  $categoryIds  Only products in these categories, or null for all.
     * @return LengthAwarePaginator<int, Product>
     */
    public function handle(string $search = '', ?array $categoryIds = null, ?ProductStatus $status = null, ?ListSort $sort = null): LengthAwarePaginator
    {
        return $this->query($search, $categoryIds, $status, $sort)->paginate(10);
    }

    /**
     * Get the query for the same products on all pages.
     *
     * @param  list<int>|null  $categoryIds  Only products in these categories, or null for all.
     * @return Builder<Product>
     */
    public function query(string $search = '', ?array $categoryIds = null, ?ProductStatus $status = null, ?ListSort $sort = null): Builder
    {
        return Product::query()
            ->when($search !== '', fn (Builder $query) => $this->search($query, $search))
            ->when($categoryIds !== null, fn (Builder $query) => $query->whereIn('category_id', $categoryIds))
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->with([
                'category',
                'images' => fn (HasMany $images) => $images->limit(1),
            ])
            ->withCount('skus')
            ->withSum('skus', 'stock')
            ->when($sort, fn (Builder $query, ListSort $sort) => $this->sort($query, $sort))
            ->latest()
            ->latest('id');
    }

    /**
     * @param  Builder<Product>  $query
     */
    protected function sort(Builder $query, ListSort $sort): void
    {
        match ($sort->column) {
            'category_name' => $query->orderBy(Category::query()
                ->selectRaw('lower(name)')
                ->whereColumn('categories.id', 'products.category_id'), $sort->direction),
            'total_stock' => $query->orderBy(Sku::query()
                ->selectRaw('coalesce(sum(stock), 0)')
                ->whereColumn('skus.product_id', 'products.id'), $sort->direction),
            'name' => $query->orderByRaw("lower(name) {$sort->direction}"),
            default => $query->orderBy($sort->column, $sort->direction),
        };
    }

    /**
     * Match the text anywhere in the product name or one of its SKU codes.
     *
     * The escape character is explicit because SQLite has no default one.
     *
     * @param  Builder<Product>  $query
     */
    protected function search(Builder $query, string $search): void
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        $query->where(fn (Builder $query) => $query
            ->whereRaw("lower(name) like lower(?) escape '!'", [$pattern])
            ->orWhereIn('id', Sku::query()
                ->select('product_id')
                ->whereRaw("lower(code) like lower(?) escape '!'", [$pattern])));
    }
}
