<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Sku;
use Inertia\Testing\AssertableInertia as Assert;

it('shows top-level categories and the newest products to guests', function () {
    $category = Category::factory()->create(['name' => 'Clothing']);
    Category::factory()->for($category, 'parent')->create();

    $products = Product::factory()->active()->for($category)->count(9)
        ->has(Sku::factory())
        ->sequence(fn ($sequence) => ['created_at' => now()->addMinutes($sequence->index)])
        ->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('shop/home')
            ->has('categories', 1)
            ->where('categories.0.name', 'Clothing')
            ->has('products', 8)
            ->where('products.0.id', $products->last()->id));
});

it('renders without any products', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('categories', [])
            ->where('products', []));
});
