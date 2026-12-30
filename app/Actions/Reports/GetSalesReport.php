<?php

namespace App\Actions\Reports;

use App\Models\Order;
use App\Services\ReportCache;
use App\Support\DateRange;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * @phpstan-type SalesDay array{date: string, orders_count: int, revenue_cents: int}
 * @phpstan-type SalesReport array{
 *     orders_count: int,
 *     revenue_cents: int,
 *     average_order_cents: int,
 *     days: list<SalesDay>,
 * }
 */
class GetSalesReport
{
    public function __construct(protected ReportCache $cache) {}

    /**
     * Summarize the sales in the range, with one entry for every day.
     *
     * Orders count on the day they were placed. Unpaid, expired and cancelled
     * orders are left out.
     *
     * @return SalesReport
     */
    public function handle(DateRange $range): array
    {
        return $this->cache->remember(
            "sales:{$range->from->toDateString()}:{$range->to->toDateString()}",
            fn (): array => $this->summarize($range),
        );
    }

    /**
     * @return SalesReport
     */
    protected function summarize(DateRange $range): array
    {
        [$expression, $bindings] = $this->storeDay($range->from);

        $rows = Order::query()
            ->sales()
            ->placedWithin($range)
            ->selectRaw($expression, $bindings)
            ->selectRaw('count(*) as orders_count, sum(total_cents) as revenue_cents')
            ->groupBy('day')
            ->toBase()
            ->get()
            ->keyBy('day');

        $days = array_map(fn (string $day): array => [
            'date' => $day,
            'orders_count' => (int) ($rows->get($day)->orders_count ?? 0),
            'revenue_cents' => (int) ($rows->get($day)->revenue_cents ?? 0),
        ], $range->days());

        $ordersCount = array_sum(array_column($days, 'orders_count'));
        $revenue = array_sum(array_column($days, 'revenue_cents'));

        return [
            'orders_count' => $ordersCount,
            'revenue_cents' => $revenue,
            'average_order_cents' => $ordersCount === 0 ? 0 : (int) round($revenue / $ordersCount),
            'days' => $days,
        ];
    }

    /**
     * Get the SQL that selects the day an order was placed in the store's time zone.
     *
     * SQLite, used only for quick local work and tests, has no time zones and
     * gets a fixed offset.
     *
     * @return array{literal-string, list<string>}
     */
    protected function storeDay(CarbonImmutable $day): array
    {
        return match (DB::getDriverName()) {
            'pgsql' => [
                "to_char(placed_at at time zone 'UTC' at time zone cast(? as text), 'YYYY-MM-DD') as day",
                [$day->timezoneName],
            ],
            'sqlite' => ['date(placed_at, ?) as day', [sprintf('%+d minutes', $day->utcOffset())]],
            default => throw new LogicException('Reports support only PostgreSQL and SQLite.'),
        };
    }
}
