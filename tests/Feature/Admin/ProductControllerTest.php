<?php

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Open the product list as an admin.
 *
 * @param  array<string, mixed>  $query
 */
function visitProducts(array $query = []): TestResponse
{
    return test()->actingAs(User::factory()->admin()->create())
        ->get(route('admin.products.index', $query))
        ->assertOk();
}

/**
 * Get the names of the products listed for the given filters.
 *
 * @param  array<string, mixed>  $query
 * @return list<string>
 */
function listedProductNames(array $query): array
{
    return array_column(visitProducts($query)->inertiaProps('products.data'), 'name');
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function productInput(array $overrides = []): array
{
    return [
        'name' => 'Linen Shirt',
        'slug' => 'linen-shirt',
        'description' => 'Light and airy.',
        'category_id' => Category::factory()->create()->id,
        'status' => 'draft',
        ...$overrides,
    ];
}

dataset('product routes', [
    'index' => ['get', 'admin.products.index', false],
    'create' => ['get', 'admin.products.create', false],
    'store' => ['post', 'admin.products.store', false],
    'edit' => ['get', 'admin.products.edit', true],
    'update' => ['put', 'admin.products.update', true],
    'destroy' => ['delete', 'admin.products.destroy', true],
]);

it('redirects guests to the login page', function (string $method, string $route, bool $needsProduct) {
    $product = Product::factory()->create();

    $this->{$method}(route($route, $needsProduct ? $product : []))->assertRedirect(route('login'));
})->with('product routes');

it('forbids customers', function (string $method, string $route, bool $needsProduct) {
    $product = Product::factory()->create();

    $this->actingAs(User::factory()->create())
        ->{$method}(route($route, $needsProduct ? $product : []))
        ->assertForbidden();

    $this->assertNotSoftDeleted($product);
})->with('product routes');

describe('index', function () {
    it('lists products with their first image, SKU count and total stock', function () {
        $this->travelTo('2026-12-30 08:00:00');
        $category = Category::factory()->create(['name' => 'Shirts']);
        $product = Product::factory()->for($category)->active()->create(['name' => 'Linen Shirt', 'slug' => 'linen-shirt']);
        ProductImage::factory()->for($product)->create(['path' => 'products/second.jpg', 'position' => 1]);
        ProductImage::factory()->for($product)->create(['path' => 'products/first.jpg', 'position' => 0]);
        Sku::factory()->for($product)->count(2)->sequence(['stock' => 3], ['stock' => 4])->create();

        visitProducts()->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/index')
            ->where('products.data', [[
                'id' => $product->id,
                'name' => 'Linen Shirt',
                'slug' => 'linen-shirt',
                'status' => 'active',
                'category_name' => 'Shirts',
                'image_url' => Storage::disk(ProductImage::disk())->url('products/first.jpg'),
                'skus_count' => 2,
                'total_stock' => 7,
                'created_at' => '2026-12-30T08:00:00+00:00',
            ]])
            ->where('filters', ['search' => '', 'category' => null, 'status' => null])
            ->where('categories', [['id' => $category->id, 'name' => 'Shirts', 'depth' => 0]]));
    });

    it('lists a product without category, images or SKUs', function () {
        Product::factory()->create(['category_id' => null]);

        visitProducts()->assertInertia(fn (Assert $page) => $page
            ->where('products.data.0.category_name', null)
            ->where('products.data.0.image_url', null)
            ->where('products.data.0.skus_count', 0)
            ->where('products.data.0.total_stock', 0));
    });

    it('shows the newest products first and breaks ties by the latest ID', function () {
        Product::factory()->create(['name' => 'Old', 'created_at' => '2026-01-01 00:00:00']);
        Product::factory()->create(['name' => 'Newest', 'created_at' => '2026-03-01 00:00:00']);
        Product::factory()->create(['name' => 'Tied A', 'created_at' => '2026-02-01 00:00:00']);
        Product::factory()->create(['name' => 'Tied B', 'created_at' => '2026-02-01 00:00:00']);

        expect(listedProductNames([]))->toBe(['Newest', 'Tied B', 'Tied A', 'Old']);
    });

    it('shows 10 products per page and keeps the filters in the page links', function () {
        Product::factory()->for(Category::factory())->count(11)->create();

        $response = visitProducts(['status' => 'draft']);

        $response->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 10)
            ->where('products.total', 11));
        expect($response->inertiaProps('products.next_page_url'))->toContain('status=draft')->toContain('page=2');
    });

    it('sorts by every column', function (string $column, array $ascending) {
        $hats = Category::factory()->create(['name' => 'hats']);
        $shirts = Category::factory()->create(['name' => 'Shirts']);
        $a = Product::factory()->for($shirts)->create(['name' => 'apron', 'created_at' => '2026-01-02']);
        $b = Product::factory()->for($hats)->active()->create(['name' => 'Beret', 'created_at' => '2026-01-01']);
        Sku::factory()->for($a)->create(['stock' => 9]);
        Sku::factory()->for($b)->count(2)->create(['stock' => 2]);

        expect(listedProductNames(['sort' => $column]))->toBe($ascending)
            ->and(listedProductNames(['sort' => $column, 'direction' => 'desc']))->toBe(array_reverse($ascending));
    })->with([
        'name' => ['name', ['apron', 'Beret']],
        'category' => ['category_name', ['Beret', 'apron']],
        'status' => ['status', ['Beret', 'apron']],
        'SKUs' => ['skus_count', ['apron', 'Beret']],
        'stock' => ['total_stock', ['Beret', 'apron']],
        'created at' => ['created_at', ['Beret', 'apron']],
    ]);

    it('ignores a sort it cannot use', function (array $query) {
        Product::factory()->create(['name' => 'Old', 'created_at' => '2026-01-01']);
        Product::factory()->create(['name' => 'New', 'created_at' => '2026-01-02']);

        expect(listedProductNames($query))->toBe(['New', 'Old']);
    })->with([
        'unknown column' => [['sort' => 'description']],
        'array' => [['sort' => ['name']]],
    ]);

    it('searches names and SKU codes in any letter case', function (string $search) {
        $match = Product::factory()->create(['name' => 'Linen Shirt']);
        Sku::factory()->for($match)->create(['code' => 'LS-Blue-01']);
        Sku::factory()->for(Product::factory()->create(['name' => 'Wool Hat']))->create(['code' => 'WH-01']);

        expect(listedProductNames(['search' => $search]))->toBe(['Linen Shirt']);
    })->with([
        'part of the name' => 'NEN shi',
        'part of a SKU code' => 'ls-bLUE',
        'surrounding spaces' => '  linen  ',
    ]);

    it('treats LIKE special characters in the search literally', function (string $search, string $expected) {
        Product::factory()->count(4)->sequence(
            ['name' => 'Plain'],
            ['name' => '50% Wool'],
            ['name' => 'Snake_Case'],
            ['name' => 'Wow! \\o/'],
        )->create();

        expect(listedProductNames(['search' => $search]))->toBe([$expected]);
    })->with([
        'percent' => ['%', '50% Wool'],
        'underscore' => ['_', 'Snake_Case'],
        'the escape character' => ['!', 'Wow! \\o/'],
        'backslash' => ['\\', 'Wow! \\o/'],
    ]);

    it('treats LIKE special characters literally in SKU codes', function () {
        Sku::factory()->for(Product::factory()->create(['name' => 'With underscore']))->create(['code' => 'A_1']);
        Sku::factory()->for(Product::factory()->create(['name' => 'Without']))->create(['code' => 'AB1']);

        expect(listedProductNames(['search' => 'a_1']))->toBe(['With underscore']);
    });

    it('filters by a category and everything nested under it', function () {
        $clothing = Category::factory()->create();
        $shirts = Category::factory()->for($clothing, 'parent')->create();
        $linen = Category::factory()->for($shirts, 'parent')->create();
        $hats = Category::factory()->for($clothing, 'parent')->create();
        Product::factory()->count(5)->sequence(
            ['name' => 'In clothing', 'category_id' => $clothing->id],
            ['name' => 'In shirts', 'category_id' => $shirts->id],
            ['name' => 'In linen', 'category_id' => $linen->id],
            ['name' => 'In hats', 'category_id' => $hats->id],
            ['name' => 'Elsewhere', 'category_id' => Category::factory()->create()->id],
        )->create();

        expect(listedProductNames(['category' => $shirts->id]))->toEqualCanonicalizing(['In shirts', 'In linen'])
            ->and(listedProductNames(['category' => $clothing->id]))
            ->toEqualCanonicalizing(['In clothing', 'In shirts', 'In linen', 'In hats']);
    });

    it('filters by status', function () {
        Product::factory()->create(['name' => 'Draft one']);
        Product::factory()->active()->create(['name' => 'Active one']);

        expect(listedProductNames(['status' => 'active']))->toBe(['Active one'])
            ->and(listedProductNames(['status' => 'draft']))->toBe(['Draft one']);
    });

    it('requires a product to match every filter', function () {
        $category = Category::factory()->create();
        Product::factory()->for($category)->active()->create(['name' => 'Linen A']);
        Product::factory()->for($category)->create(['name' => 'Linen draft']);
        $other = Product::factory()->active()->create(['name' => 'Linen elsewhere']);
        Sku::factory()->for($other)->create(['code' => 'LINEN-1']);

        $response = visitProducts(['search' => 'linen', 'category' => $category->id, 'status' => 'active']);

        $response->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.name', 'Linen A')
            ->where('filters', ['search' => 'linen', 'category' => $category->id, 'status' => 'active']));
    });

    it('ignores invalid filter values', function (array $query) {
        Product::factory()->create();

        visitProducts($query)->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('filters', ['search' => '', 'category' => null, 'status' => null]));
    })->with([
        'arrays' => [['search' => ['a'], 'category' => ['1'], 'status' => ['draft']]],
        'unknown values' => [['category' => 'shirts', 'status' => 'archived']],
        'a category that does not exist' => [['category' => 999999]],
        'a number too large for the database' => [['category' => '99999999999999999999']],
        'a null byte' => [['search' => "\0"]],
    ]);

    it('accepts a search that is not valid UTF-8', function () {
        expect(listedProductNames(['search' => "\xB1\x31"]))->toBe([]);
    });

    it('does not run more queries when there are more products', function () {
        $createProduct = function (): void {
            $product = Product::factory()->create();
            ProductImage::factory()->for($product)->count(2)->create();
            Sku::factory()->for($product)->count(2)->create();
        };
        $this->actingAs(User::factory()->admin()->create());
        $countQueries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('admin.products.index'))->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $createProduct();
        $queriesForOne = $countQueries();
        foreach (range(1, 9) as $ignored) {
            $createProduct();
        }

        expect($countQueries())->toBe($queriesForOne);
    });
});

describe('create', function () {
    it('renders the form with the categories in tree order', function () {
        $parent = Category::factory()->create(['name' => 'Clothing']);
        $other = Category::factory()->create(['name' => 'Toys']);
        $child = Category::factory()->for($parent, 'parent')->create(['name' => 'Shirts']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/products/create')
                ->where('categories', [
                    ['id' => $parent->id, 'name' => 'Clothing', 'depth' => 0],
                    ['id' => $child->id, 'name' => 'Shirts', 'depth' => 1],
                    ['id' => $other->id, 'name' => 'Toys', 'depth' => 0],
                ]));
    });
});

describe('store', function () {
    it('creates a draft and opens its edit page, whatever status is sent', function () {
        $input = productInput(['status' => 'active']);

        $response = $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.products.store'), $input);

        $product = Product::sole();
        $response->assertRedirect(route('admin.products.edit', $product))->assertSessionHas('status');
        expect($product)
            ->name->toBe('Linen Shirt')
            ->slug->toBe('linen-shirt')
            ->description->toBe('Light and airy.')
            ->category_id->toBe($input['category_id'])
            ->status->toBe(ProductStatus::Draft);
    });

    it('creates a unique slug from the name when it is left blank', function () {
        Product::factory()->create(['slug' => 'linen-shirt'])->delete();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.products.store'), productInput(['slug' => '']))
            ->assertSessionHasNoErrors();

        expect(Product::sole()->slug)->toBe('linen-shirt-2');
    });

    it('requires a name and a category', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.products.store'), [])
            ->assertSessionHasErrors([
                'name' => 'The name field is required.',
                'category_id' => 'The category field is required.',
            ]);

        $this->assertDatabaseEmpty('products');
    });
});

describe('edit', function () {
    it('sends the exact product payload', function () {
        $product = Product::factory()->active()->create([
            'name' => 'Linen Shirt',
            'slug' => 'linen-shirt',
            'description' => 'Light and airy.',
        ]);
        $lastImage = ProductImage::factory()->for($product)->create(['path' => 'products/b.jpg', 'position' => 1]);
        $firstImage = ProductImage::factory()->for($product)->create(['path' => 'products/a.jpg', 'position' => 0]);

        // Color is created first but displayed second, so IDs and display order disagree.
        $color = ProductOption::factory()->for($product)->create(['name' => 'Color', 'position' => 1]);
        $size = ProductOption::factory()->for($product)->create(['name' => 'Size', 'position' => 0]);
        $black = ProductOptionValue::factory()->for($color, 'option')->create(['value' => 'Black']);
        $large = ProductOptionValue::factory()->for($size, 'option')->create(['value' => 'L', 'position' => 1]);
        $medium = ProductOptionValue::factory()->for($size, 'option')->create(['value' => 'M', 'position' => 0]);
        $sku = Sku::factory()->for($product)->create([
            'code' => 'LS-M-BLK',
            'price_cents' => 39050,
            'compare_at_price_cents' => 45000,
            'stock' => 5,
        ]);
        $sku->optionValues()->attach([$black->id, $medium->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/products/edit')
                ->has('categories', 1)
                ->where('product', [
                    'id' => $product->id,
                    'category_id' => $product->category_id,
                    'name' => 'Linen Shirt',
                    'slug' => 'linen-shirt',
                    'description' => 'Light and airy.',
                    'status' => 'active',
                    'images' => [
                        ['id' => $firstImage->id, 'url' => Storage::disk(ProductImage::disk())->url('products/a.jpg')],
                        ['id' => $lastImage->id, 'url' => Storage::disk(ProductImage::disk())->url('products/b.jpg')],
                    ],
                    'options' => [
                        ['id' => $size->id, 'name' => 'Size', 'values' => [
                            ['id' => $medium->id, 'value' => 'M', 'is_used' => true],
                            ['id' => $large->id, 'value' => 'L', 'is_used' => false],
                        ]],
                        ['id' => $color->id, 'name' => 'Color', 'values' => [
                            ['id' => $black->id, 'value' => 'Black', 'is_used' => true],
                        ]],
                    ],
                    'skus' => [[
                        'id' => $sku->id,
                        'code' => 'LS-M-BLK',
                        'price_cents' => 39050,
                        'compare_at_price_cents' => 45000,
                        'stock' => 5,
                        'is_active' => true,
                        'created_at' => $sku->created_at->toIso8601String(),
                        'option_labels' => ['M', 'Black'],
                    ]],
                ]));
    });

    it('orders option labels by option ID when positions are equal', function () {
        $product = Product::factory()->create();
        [$first, $second] = ProductOption::factory()->for($product)->count(2)->create()->all();
        $secondValue = ProductOptionValue::factory()->for($second, 'option')->create(['value' => 'Second']);
        $firstValue = ProductOptionValue::factory()->for($first, 'option')->create(['value' => 'First']);
        Sku::factory()->for($product)->create()->optionValues()->attach([$secondValue->id, $firstValue->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.products.edit', $product))
            ->assertInertia(fn (Assert $page) => $page->where('product.skus.0.option_labels', ['First', 'Second']));
    });

    it('returns 404 for a deleted product', function () {
        $product = Product::factory()->create();
        $product->delete();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.products.edit', $product))
            ->assertNotFound();
    });
});

describe('update', function () {
    it('saves the details and returns to the edit page', function () {
        $product = Product::factory()->create(['slug' => 'linen-shirt']);
        $input = productInput(['name' => 'Linen Shirt II', 'description' => '', 'status' => 'active']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.products.update', $product), $input)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('status');

        expect($product->refresh())
            ->name->toBe('Linen Shirt II')
            ->slug->toBe('linen-shirt')
            ->description->toBeNull()
            ->category_id->toBe($input['category_id'])
            ->status->toBe(ProductStatus::Active);
    });

    it('requires a slug and a known status', function () {
        $product = Product::factory()->create(['slug' => 'linen-shirt']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.products.update', $product), productInput(['slug' => '', 'status' => 'archived']))
            ->assertSessionHasErrors(['slug', 'status']);

        expect($product->refresh())
            ->slug->toBe('linen-shirt')
            ->status->toBe(ProductStatus::Draft);
    });
});

describe('validation shared by store and update', function () {
    it('rejects invalid details', function (string $method, string $route, string $field, mixed $value) {
        $product = Product::factory()->create(['name' => 'Unchanged']);

        $this->actingAs(User::factory()->admin()->create())
            ->{$method}(route($route, $method === 'put' ? $product : []), productInput([$field => $value]))
            ->assertSessionHasErrors($field);

        expect(Product::sole()->name)->toBe('Unchanged');
    })->with([
        'store' => ['post', 'admin.products.store'],
        'update' => ['put', 'admin.products.update'],
    ])->with([
        'name too long' => ['name', str_repeat('a', 256)],
        'description too long' => ['description', str_repeat('a', 10001)],
        'uppercase slug' => ['slug', 'Linen-Shirt'],
        'slug with spaces' => ['slug', 'linen shirt'],
        'slug ending in a hyphen' => ['slug', 'linen-'],
        'slug too long' => ['slug', str_repeat('a', 256)],
        'unknown category' => ['category_id', 999999],
    ]);

    it('rejects a slug held by a deleted product and says so', function (string $method, string $route) {
        Product::factory()->create(['slug' => 'linen-shirt'])->delete();
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->{$method}(route($route, $method === 'put' ? $product : []), productInput())
            ->assertSessionHasErrors([
                'slug' => 'This slug is already used by another product, which may have been deleted. Choose a different one.',
            ]);
    })->with([
        'store' => ['post', 'admin.products.store'],
        'update' => ['put', 'admin.products.update'],
    ]);
});

describe('destroy', function () {
    it('soft deletes the product and returns to the list', function () {
        $product = Product::factory()->create();
        $sku = Sku::factory()->for($product)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status');

        $this->assertSoftDeleted($product);
        $this->assertModelExists($sku);
        expect(listedProductNames([]))->toBe([]);
    });
});
