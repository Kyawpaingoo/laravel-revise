<?php

use App\Enums\OrderStatus;
use App\Models\Sku;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('redirects guests to the login page', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

it('forbids customers', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

it('sends admins with an unverified email to the verification notice', function () {
    $this->actingAs(User::factory()->admin()->unverified()->create())
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('verification.notice'));
});

it('shows the sales of today and this month, and the latest orders', function () {
    $this->travelTo('2026-12-30 18:00:00');

    orderWith(['status' => OrderStatus::Paid, 'total_cents' => 1000, 'placed_at' => '2026-12-30 17:30:00']);
    orderWith(['status' => OrderStatus::Paid, 'total_cents' => 2000, 'placed_at' => '2026-12-30 16:30:00']);
    orderWith(['status' => OrderStatus::Paid, 'total_cents' => 4000, 'placed_at' => '2026-11-30 16:30:00']);
    $latest = orderWith(['total_cents' => 8000, 'placed_at' => '2026-12-30 17:45:00']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('sales.today', ['orders_count' => 1, 'revenue_cents' => 1000])
            ->where('sales.month', ['orders_count' => 2, 'revenue_cents' => 3000])
            ->has('latestOrders', 4)
            ->where('latestOrders.0.number', $latest->number)
            ->missing('salesByDay')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('salesByDay', 30)
                ->where('salesByDay.29', ['date' => '2026-12-31', 'orders_count' => 1, 'revenue_cents' => 1000])));
});

it('lists only SKUs for sale that are low on stock', function () {
    config(['shop.low_stock_threshold' => 3]);

    $low = sellableSku(['stock' => 3]);
    $out = sellableSku(['stock' => 0]);
    sellableSku(['stock' => 4]);
    sellableSku(['stock' => 0, 'is_active' => false]);
    Sku::factory()->create(['stock' => 0]);
    sellableSku(['stock' => 0])->product->delete();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('lowStockSkus', 2)
            ->where('lowStockSkus.0.code', $out->code)
            ->where('lowStockSkus.1.code', $low->code));
});
