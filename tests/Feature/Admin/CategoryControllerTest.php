<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function categoryInput(array $overrides = []): array
{
    return [
        'name' => 'Running Shoes',
        'slug' => 'running-shoes',
        'parent_id' => '',
        'position' => '0',
        'is_active' => '1',
        ...$overrides,
    ];
}

/**
 * Get the names of the categories listed for the given query.
 *
 * @param  array<string, mixed>  $query
 * @return list<string>
 */
function listedCategoryNames(array $query = []): array
{
    $response = test()->actingAs(User::factory()->admin()->create())
        ->get(route('admin.categories.index', $query))
        ->assertOk();

    return array_column($response->inertiaProps('categories.data'), 'name');
}

describe('access', function () {
    it('redirects guests to the login page', function (string $method, string $route) {
        $category = Category::factory()->create();

        $this->{$method}(route($route, $category))->assertRedirect(route('login'));

        $this->assertModelExists($category);
    })->with('category endpoints');

    it('forbids customers', function (string $method, string $route) {
        $category = Category::factory()->create();

        $this->actingAs(User::factory()->create())
            ->{$method}(route($route, $category), $method === 'get' ? [] : categoryInput())
            ->assertForbidden();

        $this->assertModelExists($category);
        $this->assertDatabaseMissing('categories', ['slug' => 'running-shoes']);
    })->with('category endpoints');
});

dataset('category endpoints', [
    'index' => ['get', 'admin.categories.index'],
    'create' => ['get', 'admin.categories.create'],
    'store' => ['post', 'admin.categories.store'],
    'edit' => ['get', 'admin.categories.edit'],
    'update' => ['put', 'admin.categories.update'],
    'destroy' => ['delete', 'admin.categories.destroy'],
]);

describe('index', function () {
    it('lists categories in tree order with their product counts', function () {
        $this->travelTo('2026-12-30 08:00:00');
        $second = Category::factory()->inactive()->create(['name' => 'Bags', 'slug' => 'bags', 'position' => 2]);
        $first = Category::factory()->create(['name' => 'Shoes', 'slug' => 'shoes', 'position' => 1]);
        $child = Category::factory()->for($first, 'parent')->create(['name' => 'Boots', 'slug' => 'boots']);
        Product::factory()->for($child)->create();
        Product::factory()->for($child)->create()->delete();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/categories/index')
                ->where('sort', null)
                ->where('categories.data', [
                    ['id' => $first->id, 'name' => 'Shoes', 'depth' => 0, 'parent_name' => null, 'slug' => 'shoes', 'is_active' => true, 'position' => 1, 'products_count' => 0, 'children_count' => 1, 'created_at' => '2026-12-30T08:00:00+00:00'],
                    ['id' => $child->id, 'name' => 'Boots', 'depth' => 1, 'parent_name' => 'Shoes', 'slug' => 'boots', 'is_active' => true, 'position' => 0, 'products_count' => 1, 'children_count' => 0, 'created_at' => '2026-12-30T08:00:00+00:00'],
                    ['id' => $second->id, 'name' => 'Bags', 'depth' => 0, 'parent_name' => null, 'slug' => 'bags', 'is_active' => false, 'position' => 2, 'products_count' => 0, 'children_count' => 0, 'created_at' => '2026-12-30T08:00:00+00:00'],
                ]));
    });

    it('shows 10 categories per page and keeps the sort in the page links', function () {
        Category::factory()->count(11)->create();

        $response = $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.categories.index', ['sort' => 'name', 'direction' => 'desc']))
            ->assertInertia(fn (Assert $page) => $page->has('categories.data', 10)->where('categories.total', 11));

        expect($response->inertiaProps('categories.next_page_url'))
            ->toBe(route('admin.categories.index', ['sort' => 'name', 'direction' => 'desc', 'page' => 2]));
    });

    it('shows the last page when the page is after it', function () {
        Category::factory()->count(11)->sequence(fn ($sequence) => ['name' => "Category {$sequence->index}", 'position' => $sequence->index])->create();

        expect(listedCategoryNames(['page' => 9]))->toBe(['Category 10']);
    });

    it('sorts all categories, whatever their parent', function (string $column, array $ascending) {
        $bags = Category::factory()->create(['name' => 'Bags', 'slug' => 'c', 'position' => 2, 'created_at' => '2026-01-02']);
        $shoes = Category::factory()->inactive()->create(['name' => 'Shoes', 'slug' => 'a', 'position' => 1, 'created_at' => '2026-01-03']);
        $boots = Category::factory()->inactive()->for($shoes, 'parent')->create(['name' => 'boots', 'slug' => 'b', 'created_at' => '2026-01-01']);
        Product::factory()->for($boots)->count(2)->create();
        Product::factory()->for($bags)->create();

        expect(listedCategoryNames(['sort' => $column]))->toBe($ascending);

        if ($column !== 'is_active') {
            expect(listedCategoryNames(['sort' => $column, 'direction' => 'desc']))->toBe(array_reverse($ascending));
        }
    })->with([
        'name' => ['name', ['Bags', 'boots', 'Shoes']],
        'slug' => ['slug', ['Shoes', 'boots', 'Bags']],
        'products' => ['products_count', ['Shoes', 'Bags', 'boots']],
        'status' => ['is_active', ['Bags', 'Shoes', 'boots']],
        'created at' => ['created_at', ['boots', 'Bags', 'Shoes']],
    ]);
});

describe('create', function () {
    it('offers every category as a parent', function () {
        $parent = Category::factory()->create(['name' => 'Shoes']);
        $child = Category::factory()->for($parent, 'parent')->create(['name' => 'Boots']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.categories.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/categories/index')
                ->where('form', 'create')
                ->where('category', null)
                ->has('categories.data', 2)
                ->where('parents', [
                    ['id' => $parent->id, 'name' => 'Shoes', 'depth' => 0],
                    ['id' => $child->id, 'name' => 'Boots', 'depth' => 1],
                ]));
    });
});

describe('store', function () {
    it('creates a category', function () {
        $parent = Category::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.categories.store'), categoryInput([
                'slug' => 'trail-shoes',
                'parent_id' => (string) $parent->id,
                'position' => '3',
            ]))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('status', 'Category created.');

        $this->assertDatabaseHas('categories', [
            'name' => 'Running Shoes',
            'slug' => 'trail-shoes',
            'parent_id' => $parent->id,
            'position' => 3,
            'is_active' => true,
        ]);
    });

    it('builds a unique slug from the name when the slug is blank', function () {
        Category::factory()->create(['slug' => 'running-shoes']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.categories.store'), categoryInput(['slug' => '']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', ['name' => 'Running Shoes', 'slug' => 'running-shoes-2']);
    });

    it('saves an unchecked active checkbox as inactive', function () {
        $input = categoryInput();
        unset($input['is_active']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.categories.store'), $input)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', ['slug' => 'running-shoes', 'is_active' => false]);
    });

    it('rejects invalid input', function (array $overrides, string $field, string $message) {
        Category::factory()->create(['slug' => 'taken']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.categories.store'), categoryInput($overrides))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('categories', 1);
    })->with([
        'missing name' => [['name' => ''], 'name', 'The name field is required.'],
        'long name' => [['name' => str_repeat('a', 256)], 'name', 'The name field must not be greater than 255 characters.'],
        'uppercase slug' => [['slug' => 'Shoes'], 'slug', 'The slug may only contain lowercase letters, numbers and single hyphens between them.'],
        'slug with spaces' => [['slug' => 'running shoes'], 'slug', 'The slug may only contain lowercase letters, numbers and single hyphens between them.'],
        'slug ending in a hyphen' => [['slug' => 'shoes-'], 'slug', 'The slug may only contain lowercase letters, numbers and single hyphens between them.'],
        'taken slug' => [['slug' => 'taken'], 'slug', 'The slug has already been taken.'],
        'unknown parent' => [['parent_id' => '999'], 'parent_id', 'The selected parent category is invalid.'],
        'missing position' => [['position' => ''], 'position', 'The position field is required.'],
        'negative position' => [['position' => '-1'], 'position', 'The position field must be at least 0.'],
        'fractional position' => [['position' => '1.5'], 'position', 'The position field must be an integer.'],
        'position too large for the column' => [['position' => '2147483648'], 'position', 'The position field must not be greater than 2147483647.'],
    ]);
});

describe('edit', function () {
    it('leaves the category and its descendants out of the parents', function () {
        $root = Category::factory()->create(['name' => 'Shoes', 'position' => 1]);
        $category = Category::factory()->for($root, 'parent')->create(['name' => 'Boots', 'slug' => 'boots', 'position' => 4]);
        $child = Category::factory()->for($category, 'parent')->create();
        Category::factory()->for($child, 'parent')->create();
        $other = Category::factory()->create(['name' => 'Bags', 'position' => 2]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.categories.edit', $category))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/categories/index')
                ->where('form', 'edit')
                ->has('categories.data', 5)
                ->where('category', [
                    'id' => $category->id,
                    'parent_id' => $root->id,
                    'name' => 'Boots',
                    'slug' => 'boots',
                    'is_active' => true,
                    'position' => 4,
                ])
                ->where('parents', [
                    ['id' => $root->id, 'name' => 'Shoes', 'depth' => 0],
                    ['id' => $other->id, 'name' => 'Bags', 'depth' => 0],
                ]));
    });
});

describe('update', function () {
    it('updates the category, keeping its own slug', function () {
        $category = Category::factory()->create(['slug' => 'running-shoes']);
        $parent = Category::factory()->create();
        $input = categoryInput(['parent_id' => (string) $parent->id, 'position' => '5']);
        unset($input['is_active']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.categories.update', $category), $input)
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('status', 'Category updated.');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Running Shoes',
            'slug' => 'running-shoes',
            'parent_id' => $parent->id,
            'position' => 5,
            'is_active' => false,
        ]);
    });

    it('moves a category to the top level when the parent is blank', function () {
        $category = Category::factory()->for(Category::factory(), 'parent')->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.categories.update', $category), categoryInput())
            ->assertSessionHasNoErrors();

        expect($category->refresh()->parent_id)->toBeNull();
    });

    it('rebuilds a blank slug from the name', function (string $currentSlug, string $expectedSlug) {
        Category::factory()->create(['slug' => 'running-shoes']);
        $category = Category::factory()->create(['slug' => $currentSlug]);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.categories.update', $category), categoryInput(['slug' => '']))
            ->assertSessionHasNoErrors();

        expect($category->refresh()->slug)->toBe($expectedSlug);
    })->with([
        'from an unrelated slug' => ['old-name', 'running-shoes-2'],
        'keeping one already built from it' => ['running-shoes-3', 'running-shoes-3'],
    ]);

    it('rejects a slug used by another category', function () {
        Category::factory()->create(['slug' => 'taken']);
        $category = Category::factory()->create(['slug' => 'boots']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.categories.update', $category), categoryInput(['slug' => 'taken']))
            ->assertSessionHasErrors(['slug' => 'The slug has already been taken.']);

        expect($category->refresh()->slug)->toBe('boots');
    });

    it('rejects the category itself or a descendant as its parent', function (int $generation) {
        $category = Category::factory()->create();
        $child = Category::factory()->for($category, 'parent')->create();
        $grandchild = Category::factory()->for($child, 'parent')->create();
        $parent = [$category, $child, $grandchild][$generation];

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.categories.update', $category), categoryInput(['parent_id' => (string) $parent->id]))
            ->assertSessionHasErrors(['parent_id' => 'A category cannot be moved under itself or one of its subcategories.']);

        expect($category->refresh()->parent_id)->toBeNull();
    })->with(['itself' => 0, 'child' => 1, 'grandchild' => 2]);
});

it('returns to the same page and sort after a change', function (string $method, string $route) {
    $category = Category::factory()->create();
    $query = ['page' => '2', 'sort' => 'name', 'direction' => 'desc'];

    $this->actingAs(User::factory()->admin()->create())
        ->{$method}(route($route, [...($route === 'admin.categories.store' ? [] : ['category' => $category]), ...$query]), $method === 'delete' ? [] : categoryInput())
        ->assertRedirect(route('admin.categories.index', $query));
})->with([
    'store' => ['post', 'admin.categories.store'],
    'update' => ['put', 'admin.categories.update'],
    'destroy' => ['delete', 'admin.categories.destroy'],
]);

describe('destroy', function () {
    it('deletes an empty category', function () {
        $category = Category::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('status', 'Category deleted.');

        $this->assertModelMissing($category);
    });

    it('keeps a category that has subcategories', function () {
        $category = Category::factory()->create(['name' => 'Shoes']);
        $child = Category::factory()->for($category, 'parent')->create();

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.categories.index'))
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error', '"Shoes" cannot be deleted. Move or delete its subcategories first.')
            ->assertSessionMissing('status');

        $this->assertModelExists($category);
        expect($child->refresh()->parent_id)->toBe($category->id);
    });

    it('keeps a category that has products', function () {
        $category = Category::factory()->create(['name' => 'Shoes']);
        $product = Product::factory()->for($category)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.categories.index'))
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error', '"Shoes" cannot be deleted. Move or delete its products first.')
            ->assertSessionMissing('status');

        $this->assertModelExists($category);
        expect($product->refresh()->category_id)->toBe($category->id);
    });

    it('names both blockers when a category has subcategories and products', function () {
        $category = Category::factory()->create(['name' => 'Shoes']);
        Category::factory()->for($category, 'parent')->create();
        Product::factory()->for($category)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHas('error', '"Shoes" cannot be deleted. Move or delete its subcategories and products first.');

        $this->assertModelExists($category);
    });

    it('deletes a category whose only products are deleted', function () {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create();
        $product->delete();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHas('status', 'Category deleted.');

        $this->assertModelMissing($category);
        expect($product->refresh()->category_id)->toBeNull();
    });
});
