<?php

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;

beforeEach(function () {
    $this->travelTo('2026-12-30 05:00:00');
});

/**
 * @param  array<string, mixed>  $query
 * @return array<string, list<list<mixed>>>
 */
function exportedSheets(string $route, array $query = []): array
{
    return workbookSheets(test()->actingAs(User::factory()->admin()->create())->get(route($route, $query)));
}

dataset('excel downloads', [
    'orders' => 'admin.orders.download',
    'customers' => 'admin.customers.download',
    'sales report' => 'admin.sales-report.workbook',
    'categories' => 'admin.categories.download',
    'products' => 'admin.products.download',
    'category sample' => 'admin.categories.imports.sample',
    'product sample' => 'admin.products.imports.sample',
]);

it('redirects guests to the login page', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with('excel downloads');

it('forbids customers', function (string $route) {
    $this->actingAs(User::factory()->create())->get(route($route))->assertForbidden();
})->with('excel downloads');

it('exports the filtered orders of all pages with store times and amounts in kyat', function () {
    $customer = User::factory()->create(['name' => 'Aye Aye', 'email' => 'aye@example.com']);
    foreach (range(1, 11) as $number) {
        orderWith(['number' => "ORD-{$number}", 'user_id' => $customer->id, 'status' => OrderStatus::Paid, 'total_cents' => $number * 100050]);
    }
    orderWith(['number' => 'ORD-UNPAID']);
    $customer->delete();

    $rows = exportedSheets('admin.orders.download', ['status' => 'paid', 'sort' => 'total_cents'])['Orders'];

    expect($rows)->toHaveCount(12)
        ->and(array_slice($rows[1], 0, 1))->toBe(['ORD-1'])
        ->and($rows[1][1]->format('Y-m-d H:i'))->toBe('2026-12-30 11:30')
        ->and(array_slice($rows[1], 2, 3))->toBe(['Aye Aye', 'aye@example.com', 'Paid'])
        ->and($rows[1][8])->toBe(1000.5)
        ->and($rows[11][0])->toBe('ORD-11');
});

it('exports the filtered customers', function () {
    $customer = User::factory()->create(['name' => '=1+1', 'email' => 'aye@example.com']);
    orderWith(['user_id' => $customer->id, 'status' => OrderStatus::Paid, 'total_cents' => 250000]);
    User::factory()->create()->delete();

    $rows = exportedSheets('admin.customers.download', ['status' => 'active'])['Customers'];

    expect($rows)->toHaveCount(2)
        ->and(array_slice($rows[1], 0, 5))->toBe(['=1+1', 'aye@example.com', 'Active', 1, 2500]);
});

it('never writes text as a formula', function () {
    User::factory()->create(['name' => '=HYPERLINK("x")']);

    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.customers.download'));
    $path = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($path, $response->streamedContent());

    expect(file_get_contents("zip://{$path}#xl/worksheets/sheet1.xml"))
        ->toContain('=HYPERLINK')
        ->not->toContain('<f>');

    unlink($path);
});

it('exports the sales report with every product and SKU sold', function () {
    foreach (range(1, 11) as $number) {
        orderWith(['status' => OrderStatus::Paid, 'total_cents' => 100000], ['product_name' => "Product {$number}", 'sku_code' => "SKU-{$number}", 'quantity' => 2]);
    }

    $sheets = exportedSheets('admin.sales-report.workbook', ['from' => '2026-12-29', 'to' => '2026-12-30']);

    expect($sheets['Summary'][1])->toBe(['2026-12-29', '2026-12-30', 11, 11000, 1000])
        ->and(array_slice($sheets['Days'], 1))->toBe([['2026-12-29', 0, 0], ['2026-12-30', 11, 11000]])
        ->and($sheets['Products'])->toHaveCount(12)
        ->and($sheets['SKUs'])->toHaveCount(12)
        ->and($sheets['SKUs'][1])->toBe(['SKU-1', 'Product 1', 2, 1000]);
});

it('exports categories with their parents', function () {
    $shoes = Category::factory()->create(['name' => 'Shoes', 'slug' => 'shoes', 'position' => 3]);
    Category::factory()->inactive()->for($shoes, 'parent')->create(['name' => 'Boots', 'slug' => 'boots', 'position' => 0]);

    $rows = exportedSheets('admin.categories.download')['Categories'];

    expect(array_slice($rows[1], 0, 6))->toBe(['Shoes', 'shoes', '', 3, 'Yes', 0])
        ->and(array_slice($rows[2], 0, 6))->toBe(['Boots', 'boots', 'shoes', 0, 'No', 0]);
});

it('exports one row per SKU and one for a product without SKUs', function () {
    $shirts = Category::factory()->create(['slug' => 'shirts']);
    $tee = Product::factory()->for($shirts)->active()->create(['name' => 'Tee', 'slug' => 'tee']);
    Sku::factory()->for($tee)->count(2)->create();
    Product::factory()->for($shirts)->create(['slug' => 'empty']);
    Product::factory()->create(['slug' => 'elsewhere']);

    $rows = exportedSheets('admin.products.download', ['category' => $shirts->id, 'sort' => 'name', 'direction' => 'desc'])['Products'];

    expect(collect($rows)->skip(1)->pluck(1)->countBy()->all())->toEqual(['tee' => 2, 'empty' => 1]);
});
