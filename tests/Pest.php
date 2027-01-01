<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sku;
use App\Services\Payments\JsonWebToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Create a SKU of a visible product, so that customers can buy it.
 *
 * @param  array<string, mixed>  $attributes
 */
function sellableSku(array $attributes = []): Sku
{
    return Sku::factory()->for(Product::factory()->active())->create($attributes);
}

function configureTwoC2P(): void
{
    config([
        'services.twoc2p.merchant_id' => 'JT01',
        'services.twoc2p.secret_key' => 'test-secret',
        'services.twoc2p.base_url' => 'https://2c2p.test/payment/4.3',
        'services.twoc2p.backend_return_url' => null,
    ]);
}

/**
 * Answer 2C2P requests with signed claims by endpoint, and refuse any other request.
 *
 * @param  array<string, array<string, mixed>>  $responses
 */
function fakeTwoC2P(array $responses): void
{
    Http::preventStrayRequests();
    Http::fake(collect($responses)->mapWithKeys(fn (array $claims, string $endpoint): array => [
        "https://2c2p.test/payment/4.3/{$endpoint}" => Http::response([
            'payload' => (new JsonWebToken('test-secret'))->encode($claims),
        ]),
    ])->all());
}

/**
 * Create an order in the given status, with one item and a payment.
 *
 * @param  array<string, mixed>  $order
 * @param  array<string, mixed>  $item
 */
function orderWith(array $order = [], array $item = []): Order
{
    $total = $order['total_cents'] ?? 10000;
    $order = Order::factory()->create(['subtotal_cents' => $total, 'total_cents' => $total, ...$order]);
    $isPaid = in_array($order->status, OrderStatus::sales(), true);

    OrderItem::factory()->for($order)->create(['unit_price_cents' => $total, 'line_total_cents' => $total, ...$item]);
    Payment::factory()->for($order)->create([
        'status' => $isPaid ? PaymentStatus::Paid : PaymentStatus::Pending,
        'paid_at' => $isPaid ? now() : null,
    ]);

    return $order;
}

/**
 * Read a downloaded workbook as rows of values by sheet name.
 *
 * @return array<string, list<list<mixed>>>
 */
function workbookSheets(TestResponse $response): array
{
    $response->assertOk()->assertDownload();

    $path = (string) tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($path, $response->streamedContent());

    $reader = new Reader;
    $reader->open($path);
    $sheets = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $sheets[$sheet->getName()][] = array_values($row->toArray());
        }
    }

    $reader->close();
    unlink($path);

    return $sheets;
}

/**
 * Create an uploaded workbook with one sheet.
 *
 * @param  list<list<mixed>>  $rows  The first one has the headings.
 */
function workbookUpload(array $rows): UploadedFile
{
    $path = (string) tempnam(sys_get_temp_dir(), 'xlsx');
    $writer = new Writer;
    $writer->openToFile($path);

    foreach ($rows as $row) {
        $writer->addRow(new Row(array_map(fn (mixed $value): Cell => Cell::fromValue(
            $value,
            $value instanceof DateTimeInterface ? new Style(format: 'yyyy-mm-dd') : null,
        ), $row)));
    }

    $writer->close();

    return new UploadedFile($path, 'import.xlsx', test: true);
}
