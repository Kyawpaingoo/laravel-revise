<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Reports\GetSalesReport;
use App\Actions\Reports\ListTopProducts;
use App\Actions\Reports\ListTopSkus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SalesReportRequest;
use App\Support\Csv;
use App\Support\DateRange;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesReportController extends Controller
{
    /**
     * Show the sales for a range of days.
     */
    public function show(SalesReportRequest $request, GetSalesReport $getSalesReport, ListTopProducts $listTopProducts, ListTopSkus $listTopSkus): Response
    {
        $range = $request->range();

        return Inertia::render('admin/sales-report', [
            'filters' => [
                'from' => $range->from->toDateString(),
                'to' => $range->to->toDateString(),
            ],
            'today' => DateRange::today()->toDateString(),
            'report' => Inertia::defer(fn (): array => $getSalesReport->handle($range)),
            'topProducts' => Inertia::defer(fn (): array => $listTopProducts->handle($range)),
            'topSkus' => Inertia::defer(fn (): array => $listTopSkus->handle($range)),
        ]);
    }

    /**
     * Download the sales of each day.
     */
    public function exportDays(SalesReportRequest $request, GetSalesReport $getSalesReport): StreamedResponse
    {
        $range = $request->range();

        return Csv::download(
            $this->filename('sales-by-day', $range),
            [__('Date'), __('Orders'), __('Revenue (MMK)'), __('Average order (MMK)')],
            array_map(fn (array $day): array => [
                $day['date'],
                $day['orders_count'],
                Csv::amount($day['revenue_cents']),
                Csv::amount($day['orders_count'] === 0 ? 0 : (int) round($day['revenue_cents'] / $day['orders_count'])),
            ], $getSalesReport->handle($range)['days']),
        );
    }

    /**
     * Download every SKU sold, with its quantity and revenue.
     */
    public function exportSkus(SalesReportRequest $request, ListTopSkus $listTopSkus): StreamedResponse
    {
        $range = $request->range();

        return Csv::download(
            $this->filename('sales-by-sku', $range),
            [__('SKU'), __('Product'), __('Quantity'), __('Revenue (MMK)')],
            array_map(fn (array $sku): array => [
                $sku['sku_code'],
                $sku['product_name'],
                $sku['quantity'],
                Csv::amount($sku['revenue_cents']),
            ], $listTopSkus->handle($range, limit: null)),
        );
    }

    protected function filename(string $name, DateRange $range): string
    {
        return "{$name}-{$range->from->toDateString()}-to-{$range->to->toDateString()}.csv";
    }
}
