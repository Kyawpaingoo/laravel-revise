<?php

use App\Enums\OrderStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-30 05:00:00');
});

/**
 * Load the report, including the props that are sent after the page.
 *
 * @param  array<string, mixed>  $query
 * @return array<string, mixed>
 */
function salesReport(array $query = []): array
{
    $props = [];

    test()->actingAs(User::factory()->admin()->create())
        ->get(route('admin.sales-report.show', $query))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$props): void {
            $page->component('admin/sales-report')
                ->missing('report')
                ->loadDeferredProps(function (Assert $reload) use (&$props): void {
                    $props = $reload->toArray()['props'];
                });
        });

    return $props;
}

/**
 * Download a CSV and split it into rows.
 *
 * @param  array<string, mixed>  $query
 * @return list<list<string|null>>
 */
function csvRows(string $route, array $query = []): array
{
    $content = test()->actingAs(User::factory()->admin()->create())
        ->get(route($route, $query))
        ->assertOk()
        ->assertDownload()
        ->streamedContent();

    expect($content)->toStartWith("\u{FEFF}");

    return array_map(
        fn (string $line): array => str_getcsv($line, escape: ''),
        explode("\n", trim(substr($content, 3))),
    );
}

dataset('report routes', ['admin.sales-report.show', 'admin.sales-report.days', 'admin.sales-report.skus']);

it('redirects guests to the login page', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with('report routes');

it('forbids customers', function (string $route) {
    $this->actingAs(User::factory()->create())->get(route($route))->assertForbidden();
})->with('report routes');

it('adds up sales by day in Bangkok, including days without any', function () {
    orderWith(['status' => OrderStatus::Paid, 'total_cents' => 10000, 'placed_at' => '2026-12-09 17:00:00']);
    orderWith(['status' => OrderStatus::Shipped, 'total_cents' => 5001, 'placed_at' => '2026-12-10 16:59:59']);
    orderWith(['status' => OrderStatus::Delivered, 'total_cents' => 2000, 'placed_at' => '2026-12-11 17:00:00']);
    orderWith(['status' => OrderStatus::Paid, 'total_cents' => 99999, 'placed_at' => '2026-12-09 16:59:59']);
    orderWith(['status' => OrderStatus::Paid, 'total_cents' => 99999, 'placed_at' => '2026-12-12 17:00:00']);

    expect(salesReport(['from' => '2026-12-10', 'to' => '2026-12-12'])['report'])->toBe([
        'orders_count' => 3,
        'revenue_cents' => 17001,
        'average_order_cents' => 5667,
        'days' => [
            ['date' => '2026-12-10', 'orders_count' => 2, 'revenue_cents' => 15001],
            ['date' => '2026-12-11', 'orders_count' => 0, 'revenue_cents' => 0],
            ['date' => '2026-12-12', 'orders_count' => 1, 'revenue_cents' => 2000],
        ],
    ]);
});

it('leaves out orders that are not sales', function (OrderStatus $status) {
    orderWith(['status' => $status]);

    $props = salesReport();

    expect($props['report']['orders_count'])->toBe(0)
        ->and($props['report']['average_order_cents'])->toBe(0)
        ->and($props['topProducts'])->toBe([])
        ->and($props['topSkus'])->toBe([]);
})->with([
    'awaiting payment' => OrderStatus::PendingPayment,
    'cancelled' => OrderStatus::Cancelled,
    'expired' => OrderStatus::Expired,
]);

it('ranks products and SKUs by revenue', function () {
    $paid = ['status' => OrderStatus::Paid];
    orderWith([...$paid, 'total_cents' => 1000], ['product_name' => 'Tee', 'sku_code' => 'TEE-S', 'quantity' => 1]);
    orderWith([...$paid, 'total_cents' => 4000], ['product_name' => 'Tee', 'sku_code' => 'TEE-M', 'quantity' => 4]);
    orderWith([...$paid, 'total_cents' => 4500], ['product_name' => 'Bag', 'sku_code' => 'BAG', 'quantity' => 1]);

    $props = salesReport();

    expect($props['topProducts'])->toBe([
        ['product_name' => 'Tee', 'quantity' => 5, 'revenue_cents' => 5000],
        ['product_name' => 'Bag', 'quantity' => 1, 'revenue_cents' => 4500],
    ])->and(array_column($props['topSkus'], 'sku_code'))->toBe(['BAG', 'TEE-M', 'TEE-S']);
});

it('falls back to a usable range', function (array $query, string $from, string $to) {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.sales-report.show', $query))
        ->assertInertia(fn (Assert $page) => $page->where('filters', ['from' => $from, 'to' => $to]));
})->with([
    'no range' => [[], '2026-12-01', '2026-12-30'],
    'invalid day' => [['from' => '2026-13-01', 'to' => '2026-12-05'], '2026-12-01', '2026-12-30'],
    'reversed' => [['from' => '2026-12-05', 'to' => '2026-12-01'], '2026-12-01', '2026-12-30'],
    'too long' => [['from' => '0001-01-01', 'to' => '2026-12-05'], '2025-12-05', '2026-12-05'],
]);

it('caches the figures until an order changes', function () {
    $order = orderWith(['status' => OrderStatus::Paid, 'total_cents' => 1000]);
    expect(salesReport()['report']['revenue_cents'])->toBe(1000);

    DB::table('orders')->update(['total_cents' => 9999]);
    expect(salesReport()['report']['revenue_cents'])->toBe(1000);

    $order->refresh()->update(['status' => OrderStatus::Cancelled]);
    expect(salesReport()['report']['revenue_cents'])->toBe(0);
});

it('exports the days', function () {
    orderWith(['status' => OrderStatus::Paid, 'total_cents' => 139050, 'placed_at' => '2026-12-10 05:00:00']);

    expect(csvRows('admin.sales-report.days', ['from' => '2026-12-10', 'to' => '2026-12-11']))->toBe([
        ['Date', 'Orders', 'Revenue (THB)', 'Average order (THB)'],
        ['2026-12-10', '1', '1390.50', '1390.50'],
        ['2026-12-11', '0', '0.00', '0.00'],
    ]);
});

it('exports every SKU sold without letting names run as formulas', function () {
    foreach (range(1, 11) as $number) {
        orderWith(['status' => OrderStatus::Paid], ['sku_code' => "SKU-{$number}", 'product_name' => '=HYPERLINK("x","เสื้อ")']);
    }

    $rows = csvRows('admin.sales-report.skus');

    expect($rows)->toHaveCount(12)
        ->and($rows[1][1])->toBe('\'=HYPERLINK("x","เสื้อ")');
});
