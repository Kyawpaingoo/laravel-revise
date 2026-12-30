<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderPlaced;
use App\Models\Address;
use App\Models\Order;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\Sku;
use App\Models\User;
use App\Services\CartStorage;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function checkoutInput(int $total, array $overrides = []): array
{
    return [
        'name' => 'Somchai Jaidee',
        'phone' => '081 234 5678',
        'line1' => '99 Sukhumvit Road',
        'line2' => '',
        'city' => 'Watthana',
        'state' => 'Yangon Region',
        'postal_code' => '10110',
        'country' => 'Myanmar',
        'expected_total_cents' => $total,
        ...$overrides,
    ];
}

function customerWithCart(Sku $sku, int $quantity): User
{
    $user = User::factory()->create();
    app(CartStorage::class)->put($user, $sku->id, $quantity);

    return $user;
}

beforeEach(function () {
    configureTwoC2P();
    fakeTwoC2P(['paymentToken' => ['respCode' => '0000', 'paymentToken' => 'token', 'webPaymentUrl' => 'https://pay.test/token']]);
});

it('sends guests to log in and back to the checkout', function () {
    $user = User::factory()->create();

    $this->get(route('checkout.create'))->assertRedirect(route('login'));
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('checkout.create'));
});

it('does not let guests place an order', function () {
    $this->post(route('checkout.store'), checkoutInput(0))->assertRedirect(route('login'));

    expect(Order::query()->count())->toBe(0);
});

it('shows the summary and only the addresses of the user, default first', function () {
    $user = customerWithCart(sellableSku(['price_cents' => 10000, 'stock' => 5]), 2);
    Address::factory()->create();
    Address::factory()->for($user)->create();
    $default = Address::factory()->for($user)->create(['is_default' => true]);

    $this->actingAs($user)->get(route('checkout.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('shop/checkout')
            ->has('addresses', 2)
            ->where('addresses.0.id', $default->id)
            ->where('contents.total_cents', 20000));
});

it('goes back to the cart when it cannot be checked out', function () {
    $this->actingAs(User::factory()->create())->get(route('checkout.create'))->assertRedirect(route('cart.show'));
});

it('places an order, reserves the stock and goes to the payment page', function () {
    Notification::fake();
    Event::fake([OrderPlaced::class]);
    config(['shop.shipping_cents' => 5000]);
    $sku = sellableSku(['price_cents' => 39050, 'stock' => 5]);
    $sku->optionValues()->attach(ProductOptionValue::factory()
        ->for(ProductOption::factory()->for($sku->product)->create(['name' => 'Size']), 'option')
        ->create(['value' => 'M']));
    $user = customerWithCart($sku, 2);

    $this->actingAs($user)
        ->post(route('checkout.store'), checkoutInput(83100))
        ->assertRedirect('https://pay.test/token');

    $order = Order::query()->sole();

    expect($order)
        ->user_id->toBe($user->id)
        ->status->toBe(OrderStatus::PendingPayment)
        ->subtotal_cents->toBe(78100)
        ->shipping_cents->toBe(5000)
        ->total_cents->toBe(83100)
        ->and($order->shipping_address['line1'])->toBe('99 Sukhumvit Road')
        ->and($order->shipping_address['line2'])->toBeNull()
        ->and($order->items->sole())
        ->sku_code->toBe($sku->code)
        ->product_name->toBe($sku->product->name)
        ->option_labels->toBe([['name' => 'Size', 'value' => 'M']])
        ->unit_price_cents->toBe(39050)
        ->line_total_cents->toBe(78100)
        ->and($order->payment)
        ->status->toBe(PaymentStatus::Pending)
        ->amount_cents->toBe(83100)
        ->currency->toBe('MMK')
        ->payment_url->toBe('https://pay.test/token')
        ->and($order->payment->invoice_no)->toMatch('/\A[A-Z0-9]{20}\z/')
        ->and($sku->refresh()->stock)->toBe(3)
        ->and(app(CartStorage::class)->quantities($user))->toBe([]);

    Event::assertDispatched(OrderPlaced::class);
    Notification::assertNothingSent();
});

it('keeps the order as it was when the catalog changes', function () {
    $sku = sellableSku(['price_cents' => 10000, 'stock' => 5]);
    $user = customerWithCart($sku, 1);
    $name = $sku->product->name;
    $this->actingAs($user)->post(route('checkout.store'), checkoutInput(10000));

    $sku->product->update(['name' => 'Renamed']);
    $sku->update(['price_cents' => 99900]);
    $sku->delete();

    $this->get(route('orders.show', Order::query()->sole()))
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.total_cents', 10000)
            ->where('order.items.0.product_name', $name)
            ->where('order.items.0.unit_price_cents', 10000));
});

it('rejects the order without side effects', function (Closure $change, string $field) {
    $sku = sellableSku(['price_cents' => 10000, 'stock' => 5]);
    $user = customerWithCart($sku, 2);
    $change($sku);
    $stock = $sku->refresh()->stock;

    $this->actingAs($user)
        ->post(route('checkout.store'), checkoutInput(20000))
        ->assertSessionHasErrors($field);

    expect(Order::query()->count())->toBe(0)
        ->and($sku->refresh()->stock)->toBe($stock)
        ->and(app(CartStorage::class)->quantities($user))->toBe([$sku->id => 2]);
    Http::assertNothingSent();
})->with([
    'not enough stock' => [fn (Sku $sku) => $sku->update(['stock' => 1]), 'cart'],
    'inactive SKU' => [fn (Sku $sku) => $sku->update(['is_active' => false]), 'cart'],
    'deleted product' => [fn (Sku $sku) => $sku->product->delete(), 'cart'],
    'changed price' => [fn (Sku $sku) => $sku->update(['price_cents' => 12000]), 'cart'],
]);

it('does not order twice when the form is submitted twice', function () {
    $sku = sellableSku(['price_cents' => 10000, 'stock' => 5]);
    $this->actingAs(customerWithCart($sku, 1));

    $this->post(route('checkout.store'), checkoutInput(10000));
    $this->post(route('checkout.store'), checkoutInput(10000))->assertSessionHasErrors('cart');

    expect(Order::query()->count())->toBe(1)
        ->and($sku->refresh()->stock)->toBe(4);
});

it('validates the address', function (array $overrides, string $field) {
    $user = customerWithCart(sellableSku(['price_cents' => 10000]), 1);

    $this->actingAs($user)
        ->post(route('checkout.store'), checkoutInput(10000, $overrides))
        ->assertSessionHasErrors($field);
})->with([
    'no name' => [['name' => ''], 'name'],
    'no address' => [['line1' => ''], 'line1'],
    'bad phone' => [['phone' => 'call me'], 'phone'],
    'address of another user' => [fn () => ['address_id' => Address::factory()->create()->id], 'address_id'],
]);

it('ships to a saved address', function () {
    $user = customerWithCart(sellableSku(['price_cents' => 10000]), 1);
    $address = Address::factory()->for($user)->create();

    $this->actingAs($user)
        ->post(route('checkout.store'), ['address_id' => $address->id, 'expected_total_cents' => 10000])
        ->assertSessionHasNoErrors();

    expect(Order::query()->sole()->shipping_address)->toEqual($address->toShippingAddress())
        ->and($user->addresses()->count())->toBe(1);
});

it('saves a new address only when asked, the first one as default', function () {
    $sku = sellableSku(['price_cents' => 10000, 'stock' => 5]);
    $user = customerWithCart($sku, 1);

    $this->actingAs($user)->post(route('checkout.store'), checkoutInput(10000));
    expect($user->addresses()->count())->toBe(0);

    app(CartStorage::class)->put($user, $sku->id, 1);
    $this->post(route('checkout.store'), checkoutInput(10000, ['save_address' => '1']));
    expect($user->addresses()->sole())->is_default->toBeTrue()->city->toBe('Watthana');
});

it('keeps the order payable when the payment page cannot be opened', function () {
    Http::swap(new Factory);
    Http::fake(['*' => Http::response(status: 500)]);
    $user = customerWithCart(sellableSku(['price_cents' => 10000]), 1);

    $this->actingAs($user)
        ->post(route('checkout.store'), checkoutInput(10000))
        ->assertRedirect(route('orders.show', Order::query()->sole()))
        ->assertSessionHas('error');

    expect(Order::query()->sole())->isPayable()->toBeTrue();
});
