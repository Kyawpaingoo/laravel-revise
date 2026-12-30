<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\Sku;
use App\Models\User;
use App\Services\CartStorage;
use Inertia\Testing\AssertableInertia as Assert;

dataset('shoppers', [
    'guest' => [fn () => null],
    'customer' => [fn () => tap(User::factory()->create(), fn (User $user) => test()->actingAs($user))],
]);

describe('adding', function () {
    it('adds a SKU and adds up repeated ones', function (?User $user) {
        $sku = sellableSku(['stock' => 5]);

        $this->post(route('cart.items.store'), ['sku_id' => $sku->id, 'quantity' => 2])
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->post(route('cart.items.store'), ['sku_id' => $sku->id, 'quantity' => 3])
            ->assertSessionHasNoErrors();

        expect(app(CartStorage::class)->quantities($user))->toBe([$sku->id => 5]);
    })->with('shoppers');

    it('rejects more than the stock, counting what is in the cart', function (?User $user) {
        $sku = sellableSku(['stock' => 3]);
        app(CartStorage::class)->put($user, $sku->id, 2);

        $this->post(route('cart.items.store'), ['sku_id' => $sku->id, 'quantity' => 2])
            ->assertSessionHasErrors('quantity');

        expect(app(CartStorage::class)->quantities($user))->toBe([$sku->id => 2]);
    })->with('shoppers');

    it('rejects SKUs that are not for sale', function (Sku $sku) {
        $this->post(route('cart.items.store'), ['sku_id' => $sku->id, 'quantity' => 1])
            ->assertSessionHasErrors('quantity');

        expect(app(CartStorage::class)->quantities(null))->toBe([]);
    })->with([
        'out of stock' => [fn () => sellableSku(['stock' => 0])],
        'inactive' => [fn () => sellableSku(['is_active' => false])],
        'draft product' => [fn () => Sku::factory()->create()],
        'deleted product' => [fn () => tap(sellableSku(), fn (Sku $sku) => $sku->product->delete())],
        'hidden category' => [fn () => Sku::factory()
            ->for(Product::factory()->active()->for(Category::factory()->inactive()))
            ->create()],
    ]);

    it('validates the input', function (array $input, string $field) {
        $this->post(route('cart.items.store'), ['sku_id' => sellableSku()->id, 'quantity' => 1, ...$input])
            ->assertSessionHasErrors($field);
    })->with([
        'no SKU' => [['sku_id' => null], 'sku_id'],
        'zero' => [['quantity' => 0], 'quantity'],
        'too many' => [['quantity' => 100], 'quantity'],
        'text' => [['quantity' => 'two'], 'quantity'],
    ]);
});

describe('changing', function () {
    it('sets the quantity', function (?User $user) {
        $sku = sellableSku(['stock' => 5]);
        app(CartStorage::class)->put($user, $sku->id, 1);

        $this->patch(route('cart.items.update', $sku->id), ['quantity' => 4])->assertSessionHasNoErrors();

        expect(app(CartStorage::class)->quantities($user))->toBe([$sku->id => 4]);

        $this->patch(route('cart.items.update', $sku->id), ['quantity' => 6])->assertSessionHasErrors('quantity');

        expect(app(CartStorage::class)->quantities($user))->toBe([$sku->id => 4]);
    })->with('shoppers');

    it('removes a SKU', function (?User $user) {
        [$kept, $removed] = [sellableSku(), sellableSku()];
        app(CartStorage::class)->put($user, $kept->id, 1);
        app(CartStorage::class)->put($user, $removed->id, 1);

        $this->delete(route('cart.items.destroy', $removed->id))->assertRedirect();

        expect(app(CartStorage::class)->quantities($user))->toBe([$kept->id => 1]);
    })->with('shoppers');

    it('leaves the carts of other users alone', function () {
        $sku = sellableSku(['stock' => 5]);
        $other = User::factory()->create();
        app(CartStorage::class)->put($other, $sku->id, 2);

        $this->actingAs(User::factory()->create())->delete(route('cart.items.destroy', $sku->id));

        expect(app(CartStorage::class)->quantities($other))->toBe([$sku->id => 2]);
    });
});

describe('showing', function () {
    it('lists current prices, options in display order and totals', function () {
        config(['shop.shipping_cents' => 5000]);
        $sku = sellableSku(['price_cents' => 39050, 'stock' => 5]);
        $color = ProductOption::factory()->for($sku->product)->create(['name' => 'Color', 'position' => 1]);
        $size = ProductOption::factory()->for($sku->product)->create(['name' => 'Size', 'position' => 0]);
        $sku->optionValues()->attach([
            ProductOptionValue::factory()->for($color, 'option')->create(['value' => 'Black'])->id,
            ProductOptionValue::factory()->for($size, 'option')->create(['value' => 'M'])->id,
        ]);
        app(CartStorage::class)->put(null, $sku->id, 2);

        $this->get(route('cart.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('shop/cart')
                ->where('cart.count', 2)
                ->where('contents.lines.0.option_labels', [
                    ['name' => 'Size', 'value' => 'M'],
                    ['name' => 'Color', 'value' => 'Black'],
                ])
                ->where('contents.lines.0.line_total_cents', 78100)
                ->where('contents.subtotal_cents', 78100)
                ->where('contents.total_cents', 83100)
                ->where('contents.can_checkout', true));
    });

    it('blocks checkout for products that sold out or left the store', function (Closure $change, int $subtotal) {
        $sku = sellableSku(['price_cents' => 10000, 'stock' => 5]);
        app(CartStorage::class)->put(null, $sku->id, 2);
        $change($sku);

        $this->get(route('cart.show'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('contents.lines', 1)
                ->where('contents.subtotal_cents', $subtotal)
                ->where('contents.can_checkout', false));
    })->with([
        'less stock' => [fn (Sku $sku) => $sku->update(['stock' => 1]), 20000],
        'deleted product' => [fn (Sku $sku) => $sku->product->delete(), 0],
    ]);

    it('drops SKUs that no longer exist', function () {
        $sku = sellableSku();
        app(CartStorage::class)->put(null, $sku->id, 2);
        $sku->delete();

        $this->get(route('cart.show'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('contents.lines', 0)
                ->where('contents.can_checkout', false)
                ->where('cart.count', 0));
    });
});

describe('merging on login', function () {
    it('adds the guest cart to the cart of the user', function () {
        $user = User::factory()->create();
        [$shared, $guestOnly, $userOnly] = [sellableSku(['stock' => 10]), sellableSku(['stock' => 10]), sellableSku(['stock' => 10])];
        $storage = app(CartStorage::class);
        $storage->put($user, $userOnly->id, 1);
        $storage->put($user, $shared->id, 2);
        $storage->put(null, $shared->id, 3);
        $storage->put(null, $guestOnly->id, 4);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
        expect($storage->quantities($user))->toBe([$userOnly->id => 1, $shared->id => 5, $guestOnly->id => 4])
            ->and(session('cart'))->toBeNull();
    });

    it('limits merged quantities to the stock without lowering the ones of the user', function () {
        $user = User::factory()->create();
        [$limited, $soldOut] = [sellableSku(['stock' => 4]), sellableSku(['stock' => 0])];
        $storage = app(CartStorage::class);
        $storage->put($user, $limited->id, 3);
        $storage->put($user, $soldOut->id, 2);
        $storage->put(null, $limited->id, 3);
        $storage->put(null, $soldOut->id, 1);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

        expect($storage->quantities($user))->toBe([$limited->id => 4, $soldOut->id => 2]);
    });

    it('keeps the guest cart when signing up', function () {
        $sku = sellableSku(['stock' => 5]);
        app(CartStorage::class)->put(null, $sku->id, 2);

        $this->post(route('register.store'), [
            'name' => 'New Customer',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        expect(app(CartStorage::class)->quantities(User::query()->sole()))->toBe([$sku->id => 2]);
    });

    it('keeps the guest cart when the login fails', function () {
        $sku = sellableSku(['stock' => 5]);
        app(CartStorage::class)->put(null, $sku->id, 2);

        $this->post(route('login.store'), ['email' => User::factory()->create()->email, 'password' => 'wrong']);

        expect(app(CartStorage::class)->quantities(null))->toBe([$sku->id => 2]);
    });
});
