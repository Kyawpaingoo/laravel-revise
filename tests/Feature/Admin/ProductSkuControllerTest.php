<?php

use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;

/**
 * @param  array<string, list<string>>  $options
 */
function productWithOptions(string $slug, array $options = []): Product
{
    $product = Product::factory()->create(['slug' => $slug]);

    foreach (array_keys($options) as $position => $name) {
        $option = ProductOption::factory()->for($product)->create(['name' => $name, 'position' => $position]);

        foreach ($options[$name] as $valuePosition => $value) {
            ProductOptionValue::factory()->for($option, 'option')->create(['value' => $value, 'position' => $valuePosition]);
        }
    }

    return $product;
}

function generateSkus(Product $product): TestResponse
{
    return test()->actingAs(User::factory()->admin()->create())
        ->from(route('admin.products.edit', $product))
        ->post(route('admin.products.skus.store', $product));
}

/**
 * Submit the SKU form as loaded from the given SKU, with some fields changed.
 *
 * @param  array<string, mixed>  $changes
 */
function saveSku(Sku $sku, array $changes = [], ?User $admin = null): TestResponse
{
    return test()->actingAs($admin ?? User::factory()->admin()->create())
        ->from(route('admin.products.edit', $sku->product_id))
        ->put(route('admin.products.skus.update', [$sku->product_id, $sku]), [
            'code' => $sku->code,
            'price_cents' => $sku->price_cents,
            'compare_at_price_cents' => $sku->compare_at_price_cents,
            'stock' => $sku->stock,
            'expected_stock' => $sku->stock,
            'is_active' => $sku->is_active,
            ...$changes,
        ]);
}

describe('access', function () {
    it('redirects guests to the login page', function (string $method, string $route) {
        $sku = Sku::factory()->create();

        $this->{$method}(route($route, [$sku->product_id, $sku]))->assertRedirect(route('login'));
    })->with([
        ['post', 'admin.products.skus.store'],
        ['put', 'admin.products.skus.update'],
        ['delete', 'admin.products.skus.destroy'],
    ]);

    it('forbids customers', function (string $method, string $route) {
        $sku = Sku::factory()->create();

        $this->actingAs(User::factory()->create())
            ->{$method}(route($route, [$sku->product_id, $sku]))
            ->assertForbidden();

        $this->assertDatabaseCount('skus', 1);
    })->with([
        ['post', 'admin.products.skus.store'],
        ['put', 'admin.products.skus.update'],
        ['delete', 'admin.products.skus.destroy'],
    ]);

    it("returns 404 for another product's SKU", function (string $method, string $route) {
        $sku = Sku::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->{$method}(route($route, [Product::factory()->create(), $sku]))
            ->assertNotFound();

        $this->assertModelExists($sku);
    })->with([
        ['put', 'admin.products.skus.update'],
        ['delete', 'admin.products.skus.destroy'],
    ]);
});

describe('generating', function () {
    it('creates an inactive, empty SKU for every combination', function () {
        $product = productWithOptions('classic-cotton-tee', ['Size' => ['S', 'M'], 'Color' => ['Black', 'Off White']]);

        generateSkus($product)
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('status', '4 SKUs added.');

        $skus = $product->skus()->with('optionValues')->get();
        expect($skus->mapWithKeys(fn (Sku $sku): array => [$sku->code => $sku->optionValues->pluck('value')->sort()->values()->all()])->all())
            ->toEqualCanonicalizing([
                'CLASSIC-COTTON-TEE-S-BLACK' => ['Black', 'S'],
                'CLASSIC-COTTON-TEE-S-OFF-WHITE' => ['Off White', 'S'],
                'CLASSIC-COTTON-TEE-M-BLACK' => ['Black', 'M'],
                'CLASSIC-COTTON-TEE-M-OFF-WHITE' => ['M', 'Off White'],
            ]);
        $this->assertDatabaseCount('skus', 4);
        expect(Sku::query()->where(['price_cents' => 0, 'stock' => 0, 'is_active' => false])->count())->toBe(4);
    });

    it('creates one default SKU for a product without options', function () {
        $product = productWithOptions('tote-bag');

        generateSkus($product)->assertSessionHas('status', '1 SKU added.');
        generateSkus($product)->assertSessionHas('status', 'No SKUs were missing.');

        expect($product->skus()->pluck('code')->all())->toBe(['TOTE-BAG']);
        $this->assertDatabaseEmpty('sku_option_value');
    });

    it('adds nothing when run again', function () {
        $product = productWithOptions('tee', ['Size' => ['S', 'M'], 'Color' => ['Black']]);

        generateSkus($product);
        generateSkus($product)->assertSessionHas('status', 'No SKUs were missing.');

        $this->assertDatabaseCount('skus', 2);
        $this->assertDatabaseCount('sku_option_value', 4);
    });

    it('adds only the missing SKUs and leaves existing ones alone', function () {
        $product = productWithOptions('tee', ['Size' => ['S']]);
        generateSkus($product);
        $sku = $product->skus()->sole();
        $sku->update(['code' => 'CUSTOM', 'price_cents' => 39000, 'stock' => 7, 'is_active' => true]);
        $before = $sku->fresh()->getAttributes();
        ProductOptionValue::factory()->for($product->options()->sole(), 'option')->create(['value' => 'M', 'position' => 1]);

        generateSkus($product)->assertSessionHas('status', '1 SKU added.');

        expect($sku->fresh()->getAttributes())->toBe($before)
            ->and($product->skus()->pluck('code')->all())->toBe(['CUSTOM', 'TEE-M']);
    });

    it('numbers codes that are already taken', function () {
        Sku::factory()->create(['code' => 'TEE-RED']);
        Sku::factory()->create(['code' => 'TEE-RED-2']);
        $product = productWithOptions('tee', ['Color' => ['Red', 'Red!']]);

        generateSkus($product);

        expect($product->skus()->pluck('code')->all())->toBe(['TEE-RED-3', 'TEE-RED-4']);
    });

    it('falls back to the value id when a value has no ASCII form', function () {
        $product = productWithOptions('tee', ['Color' => ['ดำ', '0']]);
        $thai = ProductOptionValue::query()->where('value', 'ดำ')->sole();

        generateSkus($product);

        expect($product->skus()->pluck('code')->all())->toBe(["TEE-V{$thai->id}", 'TEE-0']);
    });

    it('keeps codes within the column length', function () {
        $long = str_repeat('a', 255);
        $product = productWithOptions($long, ['A' => [$long, substr($long, 1).'b'], 'B' => [$long], 'C' => [$long]]);

        generateSkus($product)->assertSessionHas('status', '2 SKUs added.');

        expect($product->skus()->pluck('code')->max(fn (string $code): int => strlen($code)))->toBeLessThanOrEqual(255);
    });
});

describe('updating', function () {
    it('saves every field and logs the stock change', function () {
        $sku = Sku::factory()->inactive()->create(['stock' => 5]);
        $admin = User::factory()->admin()->create();
        Log::spy();

        saveSku($sku, [
            'code' => 'tee-m.1',
            'price_cents' => 39050,
            'compare_at_price_cents' => 45000,
            'stock' => 8,
            'is_active' => true,
        ], $admin)
            ->assertRedirect(route('admin.products.edit', $sku->product_id))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'SKU TEE-M.1 saved.');

        $this->assertDatabaseHas('skus', [
            'id' => $sku->id,
            'code' => 'TEE-M.1',
            'price_cents' => 39050,
            'compare_at_price_cents' => 45000,
            'stock' => 8,
            'is_active' => true,
        ]);
        Log::shouldHaveReceived('info')->once()->with('Stock adjusted.', [
            'sku_id' => $sku->id,
            'user_id' => $admin->id,
            'from' => 5,
            'to' => 8,
        ]);
    });

    it('rejects a stock change when the stock moved since the form loaded', function () {
        $sku = Sku::factory()->create(['stock' => 3, 'price_cents' => 10000]);
        Log::spy();

        saveSku($sku, ['stock' => 10, 'expected_stock' => 5, 'price_cents' => 20000])
            ->assertSessionHasErrors(['stock' => 'The stock changed to 3 while you were editing. Check it and save again.']);

        expect($sku->fresh())->stock->toBe(3)->price_cents->toBe(10000);
        Log::shouldNotHaveReceived('info');
    });

    it('keeps the current stock when the admin did not change it', function () {
        $sku = Sku::factory()->create(['stock' => 3]);
        Log::spy();

        saveSku($sku, ['stock' => 5, 'expected_stock' => 5, 'price_cents' => 20000])->assertSessionHasNoErrors();

        expect($sku->fresh())->stock->toBe(3)->price_cents->toBe(20000);
        Log::shouldNotHaveReceived('info');
    });

    it('clears the compare-at price', function () {
        $sku = Sku::factory()->create(['price_cents' => 10000, 'compare_at_price_cents' => 20000]);

        saveSku($sku, ['compare_at_price_cents' => null])->assertSessionHasNoErrors();

        expect($sku->fresh()->compare_at_price_cents)->toBeNull();
    });

    it('allows a free SKU only while it is inactive', function () {
        $sku = Sku::factory()->create();

        saveSku($sku, ['price_cents' => 0, 'is_active' => true])
            ->assertSessionHasErrors(['price_cents' => 'An active SKU needs a price above zero.']);
        saveSku($sku, ['price_cents' => 0, 'is_active' => false])->assertSessionHasNoErrors();

        expect($sku->fresh())->price_cents->toBe(0)->is_active->toBeFalse();
    });

    it('rejects a code used by another product, whatever its case', function () {
        Sku::factory()->create(['code' => 'TAKEN']);
        $sku = Sku::factory()->create();

        saveSku($sku, ['code' => 'taken'])->assertSessionHasErrors(['code' => 'The code has already been taken.']);
    });

    it('accepts the highest price and stock', function () {
        $sku = Sku::factory()->create();

        saveSku($sku, ['price_cents' => 999999999, 'stock' => 1000000])->assertSessionHasNoErrors();

        expect($sku->fresh())->price_cents->toBe(999999999)->stock->toBe(1000000);
    });

    it('rejects invalid values', function (string $field, mixed $value) {
        $sku = Sku::factory()->create(['price_cents' => 10000]);
        $before = $sku->fresh()->getAttributes();

        saveSku($sku, [$field => $value])->assertSessionHasErrors($field);

        expect($sku->fresh()->getAttributes())->toBe($before);
    })->with([
        'blank code' => ['code', ''],
        'code with spaces' => ['code', 'TEE M'],
        'code with other scripts' => ['code', 'เสื้อ'],
        'code starting with a dash' => ['code', '-TEE'],
        'code too long' => ['code', str_repeat('A', 256)],
        'missing price' => ['price_cents', null],
        'negative price' => ['price_cents', -1],
        'fractional price' => ['price_cents', 100.5],
        'price too high' => ['price_cents', 1000000000],
        'compare-at price equal to the price' => ['compare_at_price_cents', 10000],
        'compare-at price too high' => ['compare_at_price_cents', 1000000000],
        'fractional compare-at price' => ['compare_at_price_cents', 10000.5],
        'negative stock' => ['stock', -1],
        'fractional stock' => ['stock', 1.5],
        'stock too high' => ['stock', 1000001],
        'missing expected stock' => ['expected_stock', null],
        'missing active flag' => ['is_active', null],
    ]);
});

describe('deleting', function () {
    it('deletes the SKU and frees its option values', function () {
        $product = productWithOptions('tee', ['Size' => ['S']]);
        generateSkus($product);
        $sku = $product->skus()->sole();

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.products.edit', $product))
            ->delete(route('admin.products.skus.destroy', [$product, $sku]))
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('status', 'SKU TEE-S deleted.');

        $this->assertModelMissing($sku);
        $this->assertDatabaseEmpty('sku_option_value');
        $this->assertDatabaseCount('product_option_values', 1);
    });
});
