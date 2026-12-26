<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Create a product customers can see, with one SKU.
 *
 * @param  array<string, mixed>  $attributes
 * @param  array<string, mixed>  $sku
 */
function storeProduct(array $attributes = [], array $sku = []): Product
{
    return Product::factory()->active()->has(Sku::factory()->state($sku))->create($attributes);
}

/**
 * Get the names of the products listed for the given filters.
 *
 * @param  array<string, mixed>  $query
 * @return list<string>
 */
function storeProductNames(array $query = []): array
{
    return array_column(
        test()->get(route('products.index', $query))->assertOk()->inertiaProps('products.data'),
        'name',
    );
}

dataset('hidden products', [
    'draft' => [fn () => Product::factory()->has(Sku::factory())->create()],
    'without SKUs' => [fn () => Product::factory()->active()->create()],
    'with only inactive SKUs' => [fn () => Product::factory()->active()->has(Sku::factory()->inactive())->create()],
    'deleted' => [fn () => tap(storeProduct())->delete()],
    'in an inactive category' => [fn () => storeProduct(['category_id' => Category::factory()->inactive()->create()->id])],
    'below an inactive category' => [fn () => storeProduct([
        'category_id' => Category::factory()->for(Category::factory()->inactive(), 'parent')->create()->id,
    ])],
]);

describe('index', function () {
    it('lists what a product card shows', function () {
        $product = storeProduct(['name' => 'Linen Shirt'], ['price_cents' => 50000, 'stock' => 0]);
        Sku::factory()->for($product)->create(['price_cents' => 39050, 'compare_at_price_cents' => 45000, 'stock' => 2]);
        Sku::factory()->for($product)->inactive()->create(['price_cents' => 100]);
        ProductImage::factory()->for($product)->create(['path' => 'products/second.jpg', 'position' => 1]);
        ProductImage::factory()->for($product)->create(['path' => 'products/first.jpg', 'position' => 0]);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('shop/products/index')
                ->where('products.total', 1)
                ->where('products.data.0.name', 'Linen Shirt')
                ->where('products.data.0.image_url', fn (string $url): bool => str_ends_with($url, 'products/first.jpg'))
                ->where('products.data.0.min_price_cents', 39050)
                ->where('products.data.0.max_price_cents', 50000)
                ->where('products.data.0.is_on_sale', true)
                ->where('products.data.0.is_in_stock', true));
    });

    it('marks products as out of stock when only inactive SKUs have stock', function () {
        $product = storeProduct(sku: ['stock' => 0]);
        Sku::factory()->for($product)->inactive()->create(['stock' => 5]);

        $this->get(route('products.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.data.0.is_in_stock', false)
                ->where('products.data.0.is_on_sale', false));
    });

    it('does not list hidden products', function (Product $product) {
        expect(storeProductNames())->toBe([]);
    })->with('hidden products');

    it('filters by a category and everything nested under it', function () {
        $clothing = Category::factory()->create(['slug' => 'clothing']);
        $shirts = Category::factory()->for($clothing, 'parent')->create(['slug' => 'shirts']);
        $poloShirts = Category::factory()->for($shirts, 'parent')->create();
        storeProduct(['name' => 'Hoodie', 'category_id' => $clothing->id]);
        storeProduct(['name' => 'Tee', 'category_id' => $shirts->id]);
        storeProduct(['name' => 'Polo', 'category_id' => $poloShirts->id]);
        storeProduct(['name' => 'Mug']);

        expect(storeProductNames(['category' => 'clothing']))->toEqualCanonicalizing(['Hoodie', 'Tee', 'Polo'])
            ->and(storeProductNames(['category' => 'shirts']))->toEqualCanonicalizing(['Tee', 'Polo']);
    });

    it('returns 404 for a category customers cannot see', function (Closure $makeSlug) {
        $this->get(route('products.index', ['category' => $makeSlug()]))->assertNotFound();
    })->with([
        'unknown' => [fn () => 'unknown'],
        'inactive' => [fn () => Category::factory()->inactive()->create()->slug],
    ]);

    it('offers only visible categories as filters', function () {
        $visible = Category::factory()->create();
        Category::factory()->for(Category::factory()->inactive(), 'parent')->create();

        $this->get(route('products.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('categories', 1)
                ->where('categories.0.id', $visible->id));
    });

    it('finds products containing every search word in the name or description', function (string $search, array $names) {
        storeProduct(['name' => 'Cotton Shirt', 'description' => 'Soft and black.']);
        storeProduct(['name' => 'Cotton Socks', 'description' => null]);
        storeProduct(['name' => '100% Wool_Scarf', 'description' => 'Warm!']);

        expect(storeProductNames(['search' => $search]))->toEqualCanonicalizing($names);
    })->with([
        'any case' => ['COTTON', ['Cotton Shirt', 'Cotton Socks']],
        'words across both fields' => ['  black   cotton ', ['Cotton Shirt']],
        'percent sign' => ['%', ['100% Wool_Scarf']],
        'underscore' => ['_', ['100% Wool_Scarf']],
        'escape character' => ['!', ['100% Wool_Scarf']],
        'no match' => ['linen', []],
    ]);

    it('does not find hidden products by searching', function (Product $product) {
        expect(storeProductNames(['search' => $product->name]))->toBe([]);
    })->with('hidden products');

    it('sorts products', function (array $query, array $names) {
        storeProduct(['name' => 'Old', 'created_at' => now()->subDay()], ['price_cents' => 20000]);
        storeProduct(['name' => 'New', 'created_at' => now()], ['price_cents' => 30000]);
        $cheapest = storeProduct(['name' => 'Oldest', 'created_at' => now()->subWeek()], ['price_cents' => 90000]);
        Sku::factory()->for($cheapest)->create(['price_cents' => 10000]);

        expect(storeProductNames($query))->toBe($names);
    })->with([
        'newest by default' => [[], ['New', 'Old', 'Oldest']],
        'lowest price first' => [['sort' => 'price_asc'], ['Oldest', 'Old', 'New']],
        'highest starting price first' => [['sort' => 'price_desc'], ['New', 'Old', 'Oldest']],
        'newest for an unknown sort' => [['sort' => 'random'], ['New', 'Old', 'Oldest']],
    ]);

    it('paginates and keeps the filters in the links', function () {
        Product::factory()->active()->count(13)->has(Sku::factory())->create(['description' => 'cotton']);

        $this->get(route('products.index', ['search' => 'cotton', 'page' => 2]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('products.data', 1)
                ->where('products.total', 13)
                ->where('products.last_page', 2)
                ->where('products.prev_page_url', route('products.index', ['search' => 'cotton', 'page' => 1])));
    });

    it('ignores unusable filters', function (array $query) {
        storeProduct(['name' => 'Tee']);

        expect(storeProductNames($query))->toBe(['Tee']);
    })->with([
        'arrays' => [['search' => ['a'], 'category' => ['b'], 'sort' => ['c'], 'page' => ['d']]],
        'negative page' => [['page' => '-3']],
        'text page' => [['page' => 'abc']],
    ]);

    it('shows an empty page beyond the last one', function () {
        storeProduct();

        expect(storeProductNames(['page' => '99999999999999999999']))->toBe([]);
    });
});

describe('show', function () {
    it('shows the product with its category path, images, options and SKUs', function () {
        $clothing = Category::factory()->create(['name' => 'Clothing', 'slug' => 'clothing']);
        $shirts = Category::factory()->for($clothing, 'parent')->create(['name' => 'Shirts', 'slug' => 'shirts']);
        $product = Product::factory()->active()->for($shirts)->create(['name' => 'Tee', 'slug' => 'tee', 'description' => 'Soft.']);
        $image = ProductImage::factory()->for($product)->create();
        $size = ProductOption::factory()->for($product)->create(['name' => 'Size']);
        $large = ProductOptionValue::factory()->for($size, 'option')->create(['value' => 'L', 'position' => 1]);
        $medium = ProductOptionValue::factory()->for($size, 'option')->create(['value' => 'M', 'position' => 0]);
        $mediumSku = Sku::factory()->for($product)->hasAttached($medium, relationship: 'optionValues')
            ->create(['price_cents' => 39050, 'compare_at_price_cents' => 45000, 'stock' => 3]);
        $largeSku = Sku::factory()->for($product)->hasAttached($large, relationship: 'optionValues')
            ->outOfStock()->create(['price_cents' => 41000]);

        $this->get(route('products.show', 'tee'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('shop/products/show')
                ->where('product', [
                    'id' => $product->id,
                    'name' => 'Tee',
                    'slug' => 'tee',
                    'description' => 'Soft.',
                    'categories' => [
                        ['id' => $clothing->id, 'name' => 'Clothing', 'slug' => 'clothing'],
                        ['id' => $shirts->id, 'name' => 'Shirts', 'slug' => 'shirts'],
                    ],
                    'images' => [['id' => $image->id, 'url' => $image->url()]],
                    'options' => [[
                        'id' => $size->id,
                        'name' => 'Size',
                        'values' => [
                            ['id' => $medium->id, 'value' => 'M'],
                            ['id' => $large->id, 'value' => 'L'],
                        ],
                    ]],
                    'skus' => [
                        ['id' => $mediumSku->id, 'price_cents' => 39050, 'compare_at_price_cents' => 45000, 'stock' => 3, 'option_value_ids' => [$medium->id]],
                        ['id' => $largeSku->id, 'price_cents' => 41000, 'compare_at_price_cents' => null, 'stock' => 0, 'option_value_ids' => [$large->id]],
                    ],
                ]));
    });

    it('leaves out inactive SKUs and option values only they use', function () {
        $product = Product::factory()->active()->create();
        $size = ProductOption::factory()->for($product)->create();
        [$sold, $unsold] = ProductOptionValue::factory()->for($size, 'option')->count(2)->create();
        $activeSku = Sku::factory()->for($product)->hasAttached($sold, relationship: 'optionValues')->create();
        Sku::factory()->for($product)->hasAttached($unsold, relationship: 'optionValues')->inactive()->create();

        $this->get(route('products.show', $product->slug))
            ->assertInertia(fn (Assert $page) => $page
                ->has('product.skus', 1)
                ->where('product.skus.0.id', $activeSku->id)
                ->has('product.options.0.values', 1)
                ->where('product.options.0.values.0.id', $sold->id));
    });

    it('returns 404 for hidden products', function (Product $product) {
        $this->get(route('products.show', $product->slug))->assertNotFound();
    })->with('hidden products');

    it('returns 404 for hidden products to admins too', function () {
        $product = Product::factory()->has(Sku::factory())->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('products.show', $product->slug))
            ->assertNotFound();
    });

    it('returns 404 for an unknown product', function () {
        $this->get(route('products.show', 'unknown'))->assertNotFound();
    });
});

describe('caching', function () {
    // The array store keeps live objects, so use one that serializes like production.
    beforeEach(fn () => config(['cache.default' => 'database']));

    it('serves repeat visits without reading the catalog again', function () {
        $product = storeProduct();
        $urls = [route('home'), route('products.index'), route('products.show', $product->slug)];
        $read = fn (): array => array_map(fn (string $url) => $this->get($url)->assertOk()->inertiaProps(), $urls);

        $first = $read();
        DB::enableQueryLog();
        $second = $read();

        expect($second)->toEqual($first)
            ->and(array_filter(
                array_column(DB::getQueryLog(), 'query'),
                fn (string $sql): bool => preg_match('/"(products|categories|skus|product_\w+)"/', $sql) === 1,
            ))->toBe([]);
    });

    it('shows catalog changes right away', function (Closure $change, string $prop, mixed $expected) {
        $category = Category::factory()->create();
        $product = Product::factory()->active()->for($category)->create(['name' => 'Tee', 'slug' => 'tee']);
        $size = ProductOption::factory()->for($product)->create(['name' => 'Size']);
        $value = ProductOptionValue::factory()->for($size, 'option')->create(['value' => 'M']);
        Sku::factory()->for($product)->hasAttached($value, relationship: 'optionValues')->create(['stock' => 5]);
        $this->get(route('products.show', 'tee'))->assertOk();

        $change($product);

        $this->get(route('products.show', 'tee'))
            ->assertInertia(fn (Assert $page) => $page->where($prop, $expected));
    })->with([
        'product renamed' => [fn (Product $product) => $product->update(['name' => 'New']), 'product.name', 'New'],
        'category renamed' => [fn (Product $product) => $product->category->update(['name' => 'New']), 'product.categories.0.name', 'New'],
        'option renamed' => [fn (Product $product) => $product->options->first()->update(['name' => 'New']), 'product.options.0.name', 'New'],
        'option value renamed' => [fn (Product $product) => $product->options->first()->values->first()->update(['value' => 'New']), 'product.options.0.values.0.value', 'New'],
        'stock changed' => [fn (Product $product) => $product->skus->first()->update(['stock' => 1]), 'product.skus.0.stock', 1],
        'image added' => [fn (Product $product) => ProductImage::factory()->for($product)->create(['id' => 77]), 'product.images.0.id', 77],
    ]);

    it('hides a deleted product right away', function () {
        $product = storeProduct();
        $this->get(route('products.show', $product->slug))->assertOk();

        $product->delete();

        $this->get(route('products.show', $product->slug))->assertNotFound();
        expect(storeProductNames())->toBe([]);
    });

    it('refreshes only after the change is committed', function () {
        $product = storeProduct(['name' => 'Old', 'slug' => 'tee']);

        DB::transaction(function () use ($product): void {
            $product->update(['name' => 'New']);
            $version = cache('catalog:version');
            $product->update(['name' => 'Newer']);

            expect(cache('catalog:version'))->toBe($version);
        });

        $this->get(route('products.show', 'tee'))
            ->assertInertia(fn (Assert $page) => $page->where('product.name', 'Newer'));
    });
});
