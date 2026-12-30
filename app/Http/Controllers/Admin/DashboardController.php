<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\ListLowStockSkus;
use App\Actions\Reports\GetSalesReport;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Sku;
use App\Support\DateRange;
use Illuminate\Database\Eloquent\Relations\Relation;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    protected const int CHART_DAYS = 30;

    /**
     * Show the admin dashboard.
     */
    public function __invoke(GetSalesReport $getSalesReport, ListLowStockSkus $listLowStockSkus): Response
    {
        return Inertia::render('admin/dashboard', [
            'sales' => [
                'today' => $this->totals($getSalesReport, DateRange::lastDays(1)),
                'month' => $this->totals($getSalesReport, DateRange::thisMonth()),
            ],
            'latestOrders' => Order::query()
                ->with(['user' => fn (Relation $user) => $user->withTrashed()])
                ->latest('placed_at')
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn (Order $order): array => [
                    'number' => $order->number,
                    'status' => $order->status,
                    'customer_name' => $order->user?->name,
                    'total_cents' => $order->total_cents,
                    'placed_at' => $order->placed_at->toIso8601String(),
                ]),
            'lowStockSkus' => $listLowStockSkus->handle()->map(fn (Sku $sku): array => [
                'id' => $sku->id,
                'code' => $sku->code,
                'stock' => $sku->stock,
                'product_id' => $sku->product->id,
                'product_name' => $sku->product->name,
            ]),
            'salesByDay' => Inertia::defer(fn (): array => $getSalesReport->handle(DateRange::lastDays(self::CHART_DAYS))['days']),
        ]);
    }

    /**
     * @return array{orders_count: int, revenue_cents: int}
     */
    protected function totals(GetSalesReport $getSalesReport, DateRange $range): array
    {
        $report = $getSalesReport->handle($range);

        return [
            'orders_count' => $report['orders_count'],
            'revenue_cents' => $report['revenue_cents'],
        ];
    }
}
