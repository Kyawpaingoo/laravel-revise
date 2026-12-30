<?php

namespace App\Actions\Reports;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\ReportCache;
use App\Support\DateRange;

/**
 * @phpstan-type TopProduct array{product_name: string, quantity: int, revenue_cents: int}
 */
class ListTopProducts
{
    public function __construct(protected ReportCache $cache) {}

    /**
     * List the products with the most revenue in the range, best first.
     *
     * Names come from the order items, so deleted products are included.
     *
     * @return list<TopProduct>
     */
    public function handle(DateRange $range, int $limit = 10): array
    {
        return $this->cache->remember("top-products:{$range->from->toDateString()}:{$range->to->toDateString()}:{$limit}", fn (): array => array_values(
            OrderItem::query()
                ->whereIn('order_id', Order::query()->select('id')->sales()->placedWithin($range))
                ->select('product_name')
                ->selectRaw('sum(quantity) as units, sum(line_total_cents) as revenue_cents')
                ->groupBy('product_name')
                ->orderByDesc('revenue_cents')
                ->orderBy('product_name')
                ->limit($limit)
                ->toBase()
                ->get()
                ->map(fn (object $row): array => [
                    'product_name' => (string) $row->product_name,
                    'quantity' => (int) $row->units,
                    'revenue_cents' => (int) $row->revenue_cents,
                ])->all(),
        ));
    }
}
