<?php

namespace App\Actions\Orders;

use App\Models\Order;
use App\Models\Sku;

class ReleaseStock
{
    /**
     * Put the ordered quantities back in stock.
     *
     * Call it inside the transaction that closes the order, with the order row
     * locked, so that the stock is released exactly once.
     *
     * @return array<int, int> The released quantities by SKU ID.
     */
    public function handle(Order $order): array
    {
        $quantities = $order->items()->whereNotNull('sku_id')->pluck('quantity', 'sku_id');

        Sku::query()
            ->whereKey($quantities->keys())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->each(fn (Sku $sku) => $sku->update(['stock' => $sku->stock + $quantities[$sku->id]]));

        return $quantities->all();
    }
}
