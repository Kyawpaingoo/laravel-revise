<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

it('requires a login', function (string $method, string $route) {
    $this->{$method}(route($route, Order::factory()->create()->number))->assertRedirect(route('login'));
})->with([
    ['get', 'orders.index'],
    ['get', 'orders.show'],
    ['post', 'orders.payment'],
]);

it('lists only the orders of the user, newest first', function () {
    $user = User::factory()->create();
    Order::factory()->create();
    $old = Order::factory()->for($user)->paid()->create(['placed_at' => now()->subDay()]);
    $new = Order::factory()->for($user)->create();
    OrderItem::factory()->for($new)->count(2)->create(['quantity' => 2]);

    $this->actingAs($user)->get(route('orders.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('shop/orders/index')
            ->has('orders.data', 2)
            ->where('orders.data.0.number', $new->number)
            ->where('orders.data.0.units_count', 4)
            ->where('orders.data.1.number', $old->number)
            ->where('orders.data.1.status', 'paid'));
});

it('shows an order without internal payment data', function () {
    $order = Order::factory()->has(OrderItem::factory(), 'items')->create();
    Payment::factory()->for($order)->create(['payment_token' => 'secret-token']);

    $this->actingAs($order->user)->get(route('orders.show', $order))
        ->assertOk()
        ->assertDontSee('secret-token')
        ->assertInertia(fn (Assert $page) => $page
            ->component('shop/orders/show')
            ->where('order.number', $order->number)
            ->where('order.payment_status', 'pending')
            ->where('order.is_payable', true)
            ->has('order.items', 1)
            ->where('returnedFromPayment', false));
});

it('hides orders from everyone else, admins included', function (Closure $makeUser) {
    $order = Order::factory()->create();
    Payment::factory()->for($order)->create();

    $this->actingAs($makeUser())->get(route('orders.show', $order))->assertForbidden();
    $this->post(route('orders.payment', $order))->assertForbidden();
})->with([
    'another customer' => [fn () => User::factory()->create()],
    'admin' => [fn () => User::factory()->admin()->create()],
]);

it('reuses the payment page of an order', function () {
    Http::fake();
    $order = Order::factory()->create();
    Payment::factory()->for($order)->create(['payment_url' => 'https://pay.test/open']);

    $this->actingAs($order->user)->post(route('orders.payment', $order))->assertRedirect('https://pay.test/open');

    Http::assertNothingSent();
});

it('does not open the payment page of an order that cannot be paid', function (array $attributes) {
    Http::fake();
    $order = Order::factory()->create($attributes);
    Payment::factory()->for($order)->create(['payment_url' => 'https://pay.test/open']);

    $this->actingAs($order->user)->post(route('orders.payment', $order))
        ->assertRedirect(route('orders.show', $order))
        ->assertSessionHas('error');
})->with([
    'paid' => [['status' => OrderStatus::Paid]],
    'too old' => [fn () => ['placed_at' => now()->subMinutes(30)]],
]);
