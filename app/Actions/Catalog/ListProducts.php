<?php

namespace App\Actions\Catalog;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\Sku;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Pagination\LengthAwarePaginator;

class ListProducts
{
    /**
     * List products for the admin, newest first, with what a list row shows:
     * the category, the first image, the number of SKUs and their total stock.
     *
     * @param  list<int>|null  $categoryIds  Only products in these categories, or null for all.
     * @return LengthAwarePaginator<int, Product>
     */
    public function handle(string $search = '', ?array $categoryIds = null, ?ProductStatus $status = null): LengthAwarePaginator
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
            ->latest()
            ->latest('id')
            ->paginate(20);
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
