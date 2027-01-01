<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\User;
use App\Notifications\OrderStatusUpdate;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Get the numbers of the orders listed for the given filters.
 *
 * @param  array<string, mixed>  $query
 * @return list<string>
 */
function listedOrderNumbers(array $query = []): array
{
    $response = test()->actingAs(User::factory()->admin()->create())
        ->get(route('admin.orders.index', $query))
        ->assertOk();

    return array_column($response->inertiaProps('orders.data'), 'number');
}

function moveOrder(string $number, string $status): TestResponse
{
    return test()->actingAs(User::factory()->admin()->create())
        ->from(route('admin.orders.show', $number))
        ->patch(route('admin.orders.update', $number), ['status' => $status]);
}

dataset('order routes', [
    'index' => ['get', 'admin.orders.index', false],
    'show' => ['get', 'admin.orders.show', true],
    'update' => ['patch', 'admin.orders.update', true],
]);

it('redirects guests to the login page', function (string $method, string $route, bool $needsOrder) {
    $this->{$method}(route($route, $needsOrder ? orderWith()->number : []))->assertRedirect(route('login'));
})->with('order routes');

it('forbids customers, even for their own order', function (string $method, string $route, bool $needsOrder) {
    $order = orderWith();

    $this->actingAs($order->user)->{$method}(route($route, $needsOrder ? $order->number : []))->assertForbidden();
})->with('order routes');

it('lists every order, newest first, also those of deactivated customers', function () {
    $old = orderWith(['placed_at' => now()->subDay()], ['quantity' => 3]);
    $new = orderWith();
    $old->user->delete();

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.orders.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/orders/index')
            ->has('orders.data', 2)
            ->where('orders.data.0.number', $new->number)
            ->where('orders.data.1.number', $old->number)
            ->where('orders.data.1.units_count', 3)
            ->where('orders.data.1.customer_name', $old->user->name));
});

it('shows 10 orders per page', function () {
    foreach (range(1, 11) as $ignored) {
        orderWith();
    }

    expect(listedOrderNumbers())->toHaveCount(10)
        ->and(listedOrderNumbers(['page' => 2]))->toHaveCount(1);
});

it('sorts by every column', function (string $column, array $ascending) {
    $aye = User::factory()->create(['name' => 'aye']);
    $bo = User::factory()->create(['name' => 'Bo']);
    orderWith(['number' => 'A', 'user_id' => $bo->id, 'status' => OrderStatus::Shipped, 'total_cents' => 200, 'placed_at' => '2026-01-01', 'created_at' => '2026-01-02'], ['quantity' => 3]);
    orderWith(['number' => 'B', 'user_id' => $aye->id, 'status' => OrderStatus::Paid, 'total_cents' => 100, 'placed_at' => '2026-01-02', 'created_at' => '2026-01-01'], ['quantity' => 5]);
    $bo->delete();

    expect(listedOrderNumbers(['sort' => $column]))->toBe($ascending)
        ->and(listedOrderNumbers(['sort' => $column, 'direction' => 'desc']))->toBe(array_reverse($ascending));
})->with([
    'number' => ['number', ['A', 'B']],
    'placed' => ['placed_at', ['A', 'B']],
    'customer' => ['customer_name', ['B', 'A']],
    'status' => ['status', ['B', 'A']],
    'items' => ['units_count', ['A', 'B']],
    'total' => ['total_cents', ['B', 'A']],
    'created at' => ['created_at', ['B', 'A']],
]);

it('filters by status and number', function () {
    $paid = orderWith(['number' => 'ORD-1_A', 'status' => OrderStatus::Paid]);
    $pending = orderWith(['number' => 'ORD-12A']);

    expect(listedOrderNumbers(['status' => 'paid']))->toBe([$paid->number])
        ->and(listedOrderNumbers(['search' => 'ord-1_']))->toBe([$paid->number])
        ->and(listedOrderNumbers(['search' => '12a']))->toBe([$pending->number])
        ->and(listedOrderNumbers(['search' => 'nothing']))->toBe([]);
});

it('filters by whole days in Yangon', function () {
    $before = orderWith(['placed_at' => '2026-12-09 17:29:59']);
    $first = orderWith(['placed_at' => '2026-12-09 17:30:00']);
    $last = orderWith(['placed_at' => '2026-12-10 17:29:59']);
    $after = orderWith(['placed_at' => '2026-12-10 17:30:00']);

    expect(listedOrderNumbers(['from' => '2026-12-10', 'to' => '2026-12-10']))->toBe([$last->number, $first->number])
        ->and(listedOrderNumbers(['from' => '2026-12-11']))->toBe([$after->number])
        ->and(listedOrderNumbers(['to' => '2026-12-09']))->toBe([$before->number]);
});

it('ignores filters it cannot use', function (array $query) {
    $order = orderWith();

    expect(listedOrderNumbers($query))->toBe([$order->number]);
})->with([
    'unknown status' => [['status' => 'nope']],
    'impossible day' => [['from' => '2026-02-31']],
    'not a day' => [['to' => 'yesterday']],
    'arrays' => [['status' => ['paid'], 'from' => ['x'], 'search' => ['y']]],
    'null byte' => [['search' => "\0"]],
]);

it('shows an order with its payment but no payment token', function () {
    $order = orderWith(['status' => OrderStatus::Paid]);
    $order->payment->update(['tran_ref' => 'T-1', 'payment_token' => 'secret-token']);

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.orders.show', $order->number))
        ->assertOk()
        ->assertDontSee('secret-token')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/orders/show')
            ->where('order.number', $order->number)
            ->where('order.next_statuses', ['processing', 'cancelled'])
            ->where('order.customer.email', $order->user->email)
            ->where('order.payment.status', 'paid')
            ->where('order.payment.tran_ref', 'T-1')
            ->has('order.items', 1));
});

it('moves an order through its steps and emails the customer each time', function () {
    Notification::fake();
    $order = orderWith(['status' => OrderStatus::Paid]);

    foreach ([OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered] as $status) {
        moveOrder($order->number, $status->value)
            ->assertRedirect(route('admin.orders.show', $order->number))
            ->assertSessionHasNoErrors();

        expect($order->refresh()->status)->toBe($status);
        Notification::assertSentTo($order->user, fn (OrderStatusUpdate $email): bool => $email->status === $status);
    }

    Notification::assertCount(3);
});

it('refuses steps that do not follow from the current status', function (OrderStatus $from, string $to) {
    Notification::fake();
    $sku = sellableSku(['stock' => 1]);
    $order = orderWith(['status' => $from], ['sku_id' => $sku->id]);

    moveOrder($order->number, $to)->assertSessionHasErrors('status');

    expect($order->refresh()->status)->toBe($from)
        ->and($sku->refresh()->stock)->toBe(1);
    Notification::assertNothingSent();
})->with([
    'marking as paid by hand' => [OrderStatus::PendingPayment, 'paid'],
    'skipping a step' => [OrderStatus::Paid, 'shipped'],
    'repeating a step' => [OrderStatus::Processing, 'processing'],
    'going back' => [OrderStatus::Shipped, 'processing'],
    'cancelling after shipping' => [OrderStatus::Shipped, 'cancelled'],
    'cancelling twice' => [OrderStatus::Cancelled, 'cancelled'],
    'reviving an expired order' => [OrderStatus::Expired, 'paid'],
    'unknown status' => [OrderStatus::Paid, 'nope'],
]);

it('releases the stock of a cancelled order', function (OrderStatus $status, PaymentStatus $paymentStatus) {
    Notification::fake();
    $sku = sellableSku(['stock' => 1]);
    $order = orderWith(['status' => $status], ['sku_id' => $sku->id, 'quantity' => 2]);

    moveOrder($order->number, 'cancelled')->assertSessionHasNoErrors();

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($order->payment->status)->toBe($paymentStatus)
        ->and($sku->refresh()->stock)->toBe(3);
    Notification::assertSentToTimes($order->user, OrderStatusUpdate::class, 1);
})->with([
    'unpaid' => [OrderStatus::PendingPayment, PaymentStatus::Expired],
    'paid' => [OrderStatus::Paid, PaymentStatus::Paid],
    'processing' => [OrderStatus::Processing, PaymentStatus::Paid],
]);

it('cancels an order whose SKU was deleted', function () {
    $order = orderWith(['status' => OrderStatus::Paid]);

    moveOrder($order->number, 'cancelled')->assertSessionHasNoErrors();

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled);
});

it('mentions the refund only to customers who paid', function (OrderStatus $status, bool $mentionsRefund) {
    $order = orderWith(['status' => $status]);

    $html = (string) (new OrderStatusUpdate($order, OrderStatus::Cancelled))->toMail($order->user)->render();

    expect(str_contains($html, 'refund'))->toBe($mentionsRefund);
})->with([
    'paid' => [OrderStatus::Paid, true],
    'unpaid' => [OrderStatus::PendingPayment, false],
]);

it('processes orders of deactivated customers without emailing them', function () {
    Notification::fake();
    Exceptions::fake();
    $order = orderWith(['status' => OrderStatus::Paid]);
    $order->user->delete();

    moveOrder($order->number, 'processing')->assertSessionHasNoErrors();

    expect($order->refresh()->status)->toBe(OrderStatus::Processing);
    Notification::assertNothingSent();
    Exceptions::assertNothingReported();
});
