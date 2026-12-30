<?php

use App\Enums\OrderStatus;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Get the names of the customers listed for the given filters.
 *
 * @param  array<string, mixed>  $query
 * @return list<string>
 */
function listedCustomerNames(array $query = []): array
{
    $response = test()->actingAs(User::factory()->admin()->create())
        ->get(route('admin.customers.index', $query))
        ->assertOk();

    return array_column($response->inertiaProps('customers.data'), 'name');
}

dataset('customer routes', [
    'index' => ['get', 'admin.customers.index', false],
    'show' => ['get', 'admin.customers.show', true],
    'deactivate' => ['delete', 'admin.customers.destroy', true],
    'reactivate' => ['post', 'admin.customers.restore', true],
]);

it('redirects guests to the login page', function (string $method, string $route, bool $needsCustomer) {
    $this->{$method}(route($route, $needsCustomer ? User::factory()->create() : []))->assertRedirect(route('login'));
})->with('customer routes');

it('forbids customers', function (string $method, string $route, bool $needsCustomer) {
    $this->actingAs(User::factory()->create())
        ->{$method}(route($route, $needsCustomer ? User::factory()->create() : []))
        ->assertForbidden();
})->with('customer routes');

it('does not treat admins as customers', function () {
    $admin = User::factory()->admin()->create();

    expect(listedCustomerNames())->toBe([]);

    $this->get(route('admin.customers.show', $admin))->assertForbidden();
    $this->delete(route('admin.customers.destroy', $admin))->assertForbidden();

    expect($admin->refresh()->trashed())->toBeFalse();
});

it('lists customers with what they spent on paid orders', function () {
    $customer = User::factory()->create();
    orderWith(['user_id' => $customer->id, 'status' => OrderStatus::Paid, 'total_cents' => 10000]);
    orderWith(['user_id' => $customer->id, 'status' => OrderStatus::Delivered, 'total_cents' => 5000]);
    orderWith(['user_id' => $customer->id, 'status' => OrderStatus::Cancelled, 'total_cents' => 70000]);
    orderWith(['user_id' => $customer->id, 'total_cents' => 90000]);

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.customers.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/customers/index')
            ->has('customers.data', 1)
            ->where('customers.data.0.sales_count', 2)
            ->where('customers.data.0.spent_cents', 15000));
});

it('searches names and emails and filters by status', function () {
    User::factory()->create(['name' => 'Somchai Jaidee', 'email' => 'som@example.com']);
    User::factory()->create(['name' => 'Aye Aye', 'email' => 'aye_1@example.com'])->delete();

    expect(listedCustomerNames(['search' => 'JAIDEE']))->toBe(['Somchai Jaidee'])
        ->and(listedCustomerNames(['search' => 'aye_']))->toBe(['Aye Aye'])
        ->and(listedCustomerNames(['search' => '%']))->toBe([])
        ->and(listedCustomerNames(['status' => 'active']))->toBe(['Somchai Jaidee'])
        ->and(listedCustomerNames(['status' => 'deactivated']))->toBe(['Aye Aye'])
        ->and(listedCustomerNames(['status' => 'nope']))->toHaveCount(2);
});

it('shows a customer with only their own orders', function (bool $isActive) {
    $customer = User::factory()->create();
    $order = orderWith(['user_id' => $customer->id, 'status' => OrderStatus::Paid, 'total_cents' => 12345]);
    orderWith(['status' => OrderStatus::Paid]);

    if (! $isActive) {
        $customer->delete();
    }

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.customers.show', $customer))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/customers/show')
            ->where('customer.email', $customer->email)
            ->where('customer.is_active', $isActive)
            ->where('customer.spent_cents', 12345)
            ->has('orders.data', 1)
            ->where('orders.data.0.number', $order->number));
})->with(['active' => true, 'deactivated' => false]);

it('locks a deactivated customer out until they are reactivated', function () {
    $customer = User::factory()->create();
    $customer->createToken('phone');
    $admin = User::factory()->admin()->create();
    $login = ['email' => $customer->email, 'password' => 'password'];

    $this->actingAs($admin)->delete(route('admin.customers.destroy', $customer))
        ->assertRedirect(route('admin.customers.show', $customer));

    expect($customer->refresh()->trashed())->toBeTrue()
        ->and($customer->tokens()->count())->toBe(0);

    $this->post(route('logout'));
    $this->post(route('login.store'), $login);
    $this->assertGuest();

    $this->actingAs($admin)->post(route('admin.customers.restore', $customer))
        ->assertRedirect(route('admin.customers.show', $customer));

    $this->post(route('logout'));
    $this->post(route('login.store'), $login);
    $this->assertAuthenticatedAs($customer);
});

it('ends the open sessions of a deactivated customer', function () {
    $customer = User::factory()->create();
    $this->post(route('login.store'), ['email' => $customer->email, 'password' => 'password']);
    $this->get(route('orders.index'))->assertOk();

    User::query()->findOrFail($customer->id)->delete();
    $this->app['auth']->forgetGuards();

    $this->get(route('orders.index'))->assertRedirect(route('login'));
});
