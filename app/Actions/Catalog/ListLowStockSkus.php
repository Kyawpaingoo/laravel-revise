<?php

namespace App\Actions\Catalog;

use App\Enums\ProductStatus;
use App\Models\Sku;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ListLowStockSkus
{
    /**
     * List the SKUs for sale that are about to run out, lowest stock first.
     *
     * @return Collection<int, Sku>
     */
    public function handle(int $limit = 10): Collection
    {
        return Sku::query()
            ->where('is_active', true)
            ->where('stock', '<=', config()->integer('shop.low_stock_threshold'))
            ->whereHas('product', fn (Builder $product) => $product->where('status', ProductStatus::Active))
            ->with('product')
            ->orderBy('stock')
            ->orderBy('code')
            ->limit($limit)
            ->get();
    }
}
