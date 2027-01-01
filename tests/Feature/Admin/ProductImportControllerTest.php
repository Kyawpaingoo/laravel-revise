<?php

use App\Actions\Catalog\ImportProducts;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Build a valid row with the given values by column key.
 *
 * @param  array<string, mixed>  $overrides
 * @return list<mixed>
 */
function productRow(array $overrides = []): array
{
    return array_values([
        ...array_fill_keys(array_keys(ImportProducts::COLUMNS), null),
        'name' => 'Tee',
        'slug' => 'tee',
        'category_slug' => 'shirts',
        'code' => 'TEE',
        'price' => 39000,
        'stock' => 5,
        ...$overrides,
    ]);
}

/**
 * @param  list<list<mixed>>  $rows
 */
function importProducts(array $rows): TestResponse
{
    return test()->actingAs(User::factory()->admin()->create())
        ->post(route('admin.products.imports.store'), [
            'file' => workbookUpload([array_values(ImportProducts::COLUMNS), ...$rows]),
        ]);
}

it('requires an admin', function () {
    $this->get(route('admin.products.imports.create'))->assertRedirect(route('login'));
    $this->post(route('admin.products.imports.store'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create());
    $this->get(route('admin.products.imports.create'))->assertForbidden();
    $this->post(route('admin.products.imports.store'))->assertForbidden();
});

it('shows the import form over the list', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.products.imports.create'))
        ->assertInertia(fn (Assert $page) => $page->component('admin/products/index')->where('form', 'import'));
});

it('creates a product with its options and SKUs', function () {
    $category = Category::factory()->create(['slug' => 'shirts']);
    $options = ['option_1' => 'Size', 'option_2' => 'Color'];

    importProducts([
        productRow([...$options, 'description' => 'Soft.', 'status' => 'Active', 'value_1' => 'M', 'value_2' => 'Black', 'code' => 'tee-m-black', 'price' => '39,000.50', 'compare_at_price' => 45000]),
        productRow([...$options, 'category_slug' => null, 'value_1' => 42, 'value_2' => 'black', 'code' => 'TEE-42-BLACK', 'price' => 19.99, 'is_active' => 'No']),
    ])->assertRedirect(route('admin.products.index'))->assertSessionHas('status', '1 product and 2 SKUs created.');

    $product = Product::query()->sole();
    $skus = $product->skus()->with('optionValues.option')->get();

    expect($product->only(['name', 'slug', 'category_id', 'description', 'status']))->toBe([
        'name' => 'Tee', 'slug' => 'tee', 'category_id' => $category->id, 'description' => 'Soft.', 'status' => ProductStatus::Active,
    ])
        ->and($product->options()->with('values')->get()->mapWithKeys(fn ($option) => [$option->name => $option->values->pluck('value')->all()])->all())
        ->toBe(['Size' => ['M', '42'], 'Color' => ['Black']])
        ->and($skus[0]->only(['code', 'price_cents', 'compare_at_price_cents', 'stock', 'is_active']))
        ->toBe(['code' => 'TEE-M-BLACK', 'price_cents' => 3900050, 'compare_at_price_cents' => 4500000, 'stock' => 5, 'is_active' => true])
        ->and($skus[1]->only(['price_cents', 'is_active']))->toBe(['price_cents' => 1999, 'is_active' => false])
        ->and(array_column($skus[1]->optionLabels(), 'value'))->toBe(['42', 'Black']);
});

it('creates a product without SKUs as a draft', function () {
    Category::factory()->create(['slug' => 'shirts']);

    importProducts([productRow(['slug' => null, 'name' => 'Linen Shirt', 'code' => null, 'price' => null, 'stock' => null])])
        ->assertSessionHas('status', '1 product and 0 SKUs created.');

    $this->assertDatabaseHas('products', ['slug' => 'linen-shirt', 'status' => 'draft']);
});

it('skips products and SKU codes that exist without changing them', function () {
    Category::factory()->create(['slug' => 'shirts']);
    $existing = Product::factory()->create(['name' => 'Old', 'slug' => 'tee']);
    $sku = Sku::factory()->for($existing)->create(['code' => 'TAKEN', 'stock' => 1]);
    Product::factory()->create(['slug' => 'deleted'])->delete();
    $option = ['name' => 'Bag', 'slug' => 'bag', 'option_1' => 'Size'];

    importProducts([
        productRow(),
        productRow(['slug' => 'deleted', 'code' => 'DEL']),
        productRow([...$option, 'value_1' => 'S', 'code' => 'taken']),
        productRow([...$option, 'value_1' => 'L', 'code' => 'BAG-L']),
    ])->assertSessionHas('status', '1 product and 1 SKU created. Skipped 3 that already exist: tee, deleted, TAKEN.');

    expect($existing->refresh()->name)->toBe('Old')
        ->and($existing->skus()->count())->toBe(1)
        ->and($sku->refresh()->stock)->toBe(1)
        ->and(Product::query()->where('slug', 'bag')->sole()->skus()->pluck('code')->all())->toBe(['BAG-L']);
});

it('imports nothing and names the row when one is wrong', function (array $overrides, string $message) {
    Category::factory()->create(['slug' => 'shirts']);

    importProducts([productRow(['option_1' => 'Size', 'value_1' => 'M']), productRow($overrides)])
        ->assertSessionHasErrors(['rows.3' => "Row 3: {$message}"]);

    $this->assertDatabaseEmpty('products');
    $this->assertDatabaseEmpty('skus');
})->with([
    'unknown category' => [['slug' => 'b', 'code' => 'B', 'category_slug' => 'nowhere'], 'There is no category with the slug "nowhere". Create or import it first.'],
    'missing category' => [['slug' => 'b', 'code' => 'B', 'category_slug' => null], 'The category slug field is required.'],
    'unknown status' => [['slug' => 'b', 'code' => 'B', 'status' => 'Live'], 'The status must be Draft or Active.'],
    'code twice' => [['slug' => 'b', 'code' => 'tee'], 'Row 2 already has the SKU code "TEE".'],
    'missing code' => [['slug' => 'b', 'code' => null], 'Enter the SKU code.'],
    'invalid code' => [['slug' => 'b', 'code' => 'B B'], 'Use only letters A-Z, digits, dots, dashes and underscores, starting with a letter or digit.'],
    'unreadable price' => [['slug' => 'b', 'code' => 'B', 'price' => '39 USD'], 'Enter the price as an amount, such as 39000 or 39000.50.'],
    'fractions of a pya' => [['slug' => 'b', 'code' => 'B', 'price' => 1.005], 'Enter the price as an amount, such as 39000 or 39000.50.'],
    'price too high' => [['slug' => 'b', 'code' => 'B', 'price' => 10000000], 'The price can be at most 9,999,999.99 Ks.'],
    'active without a price' => [['slug' => 'b', 'code' => 'B', 'price' => 0], 'An active SKU needs a price above zero.'],
    'compare-at price too low' => [['slug' => 'b', 'code' => 'B', 'compare_at_price' => 39000], 'The compare-at price must be higher than the price.'],
    'negative stock' => [['slug' => 'b', 'code' => 'B', 'stock' => -1], 'The stock must be a whole number from 0 to 1,000,000.'],
    'same option values' => [['code' => 'B', 'option_1' => 'Size', 'value_1' => 'm'], 'Row 2 already has these option values.'],
    'missing option value' => [['code' => 'B', 'option_1' => 'Size'], 'Enter a value for the option "Size".'],
    'another option name' => [['code' => 'B', 'option_1' => 'Fit', 'value_1' => 'L'], '"Option 1 name" differs from the first row of the product.'],
    'another product name' => [['name' => 'Other', 'code' => 'B', 'option_1' => 'Size', 'value_1' => 'L'], '"Product name" differs from row 2, which is the same product.'],
    'a date' => [['slug' => 'b', 'code' => new DateTimeImmutable('2026-01-02')], '"SKU code" contains a date or an error. Format the cell as text and enter it again.'],
]);

it('accepts its own sample and its own export', function () {
    Category::factory()->create(['slug' => 'shirts']);
    $this->actingAs(User::factory()->admin()->create());

    $sample = workbookSheets($this->get(route('admin.products.imports.sample')))['Products'];
    $this->post(route('admin.products.imports.store'), ['file' => workbookUpload($sample)])->assertSessionHasNoErrors();

    $export = workbookSheets($this->get(route('admin.products.download', ['sort' => 'name'])))['Products'];
    expect($export)->toHaveCount(4);

    Product::query()->forceDelete();
    $this->post(route('admin.products.imports.store'), ['file' => workbookUpload($export)])->assertSessionHasNoErrors();

    expect(workbookSheets($this->get(route('admin.products.download', ['sort' => 'name'])))['Products'])->toEqual($export);
});
