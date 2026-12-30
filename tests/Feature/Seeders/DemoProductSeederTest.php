<?php

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Sku;
use Database\Seeders\DemoProductSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(ProductImage::disk());
    Http::preventStrayRequests();
});

it('adds 20 products with options, SKUs and photos', function () {
    Http::fake(['picsum.photos/*' => Http::response('jpeg-bytes')]);

    $this->seed(DemoProductSeeder::class);

    expect(Product::query()->count())->toBe(20)
        ->and(Sku::query()->count())->toBe(67)
        ->and(ProductImage::query()->count())->toBe(20 * DemoProductSeeder::IMAGES_PER_PRODUCT);

    $sku = Sku::query()->where('code', 'LINEN-BUTTON-UP-SHIRT-M-NAVY')->sole();
    expect($sku->price_cents)->toBe(4500000)
        ->and($sku->is_active)->toBeTrue()
        ->and($sku->optionValues->pluck('value')->sort()->values()->all())->toBe(['M', 'Navy']);

    ProductImage::query()->each(fn (ProductImage $image) => Storage::disk(ProductImage::disk())->assertExists($image->path));
});

it('skips products that already exist when run again', function () {
    Http::fake(['picsum.photos/*' => Http::response('jpeg-bytes')]);

    $this->seed(DemoProductSeeder::class);
    $this->seed(DemoProductSeeder::class);

    expect(Product::query()->count())->toBe(20)
        ->and(Sku::query()->count())->toBe(67);
});

it('saves nothing for a product whose photo download fails', function () {
    Http::fake(['picsum.photos/*' => Http::response('', 500)]);

    expect(fn () => $this->seed(DemoProductSeeder::class))->toThrow(Exception::class);

    $this->assertDatabaseEmpty('products');
    Storage::disk(ProductImage::disk())->assertEmpty();
});
