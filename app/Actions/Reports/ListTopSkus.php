<?php

namespace App\Actions\Reports;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\ReportCache;
use App\Support\DateRange;
use Illuminate\Database\Eloquent\Builder;

/**
 * @phpstan-type TopSku array{sku_code: string, product_name: string, quantity: int, revenue_cents: int}
 */
class ListTopSkus
{
    public function __construct(protected ReportCache $cache) {}

    /**
     * List the SKUs with the most revenue in the range, best first.
     *
     * @param  int|null  $limit  Null lists every SKU sold.
     * @return list<TopSku>
     */
    public function handle(DateRange $range, ?int $limit = 10): array
    {
        return $this->cache->remember("top-skus:{$range->from->toDateString()}:{$range->to->toDateString()}:".($limit ?? 'all'), fn (): array => array_values(
            OrderItem::query()
                ->whereIn('order_id', Order::query()->select('id')->sales()->placedWithin($range))
                ->select('sku_code')
                ->selectRaw('max(product_name) as product_name, sum(quantity) as units, sum(line_total_cents) as revenue_cents')
                ->groupBy('sku_code')
                ->orderByDesc('revenue_cents')
                ->orderBy('sku_code')
                ->when($limit !== null, fn (Builder $query) => $query->limit((int) $limit))
                ->toBase()
                ->get()
                ->map(fn (object $row): array => [
                    'sku_code' => (string) $row->sku_code,
                    'product_name' => (string) $row->product_name,
                    'quantity' => (int) $row->units,
                    'revenue_cents' => (int) $row->revenue_cents,
                ])->all(),
        ));
    }
}
