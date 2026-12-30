<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Notifications\OrderConfirmation;
use App\Notifications\OrderStatusUpdate;
use App\Services\Payments\JsonWebToken;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

function notifyPayment(Payment $payment, string $secret = 'test-secret', string $merchantId = 'JT01'): TestResponse
{
    return test()->postJson(route('payments.twoc2p.webhook'), [
        'payload' => (new JsonWebToken($secret))->encode([
            'merchantID' => $merchantId,
            'invoiceNo' => $payment->invoice_no,
            'respCode' => '0000',
        ]),
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function fakeInquiry(Payment $payment, array $overrides = []): void
{
    fakeTwoC2P(['paymentInquiry' => [
        'invoiceNo' => $payment->invoice_no,
        'amount' => $payment->amount_cents / 100,
        'currencyCode' => 'MMK',
        'tranRef' => '4242424',
        'channelCode' => 'VI',
        'cardNo' => '411111XXXXXX1111',
        'cardToken' => 'card-token',
        'respCode' => '0000',
        'respDesc' => 'Success',
        ...$overrides,
    ]]);
}

beforeEach(function () {
    Notification::fake();
    configureTwoC2P();

    $this->sku = sellableSku(['stock' => 3]);
    $this->order = Order::factory()->create(['total_cents' => 39050]);
    OrderItem::factory()->for($this->order)->create(['sku_id' => $this->sku->id, 'quantity' => 2]);
    $this->payment = Payment::factory()->for($this->order)->create();
});

it('marks the order paid once the inquiry confirms it', function () {
    fakeInquiry($this->payment);

    notifyPayment($this->payment)->assertOk();

    expect($this->order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($this->sku->refresh()->stock)->toBe(3)
        ->and($this->payment->refresh())
        ->status->toBe(PaymentStatus::Paid)
        ->paid_at->not->toBeNull()
        ->tran_ref->toBe('4242424')
        ->channel_code->toBe('VI')
        ->and($this->payment->response)->not->toHaveKeys(['cardNo', 'cardToken']);

    Notification::assertSentToTimes($this->order->user, OrderConfirmation::class, 1);
    Http::assertSent(fn ($request) => (new JsonWebToken('test-secret'))->decode($request['payload']) == [
        'merchantID' => 'JT01',
        'invoiceNo' => $this->payment->invoice_no,
    ]);
});

it('marks the order paid when 2C2P converts the amount to the currency of the merchant', function () {
    fakeInquiry($this->payment, [
        'amount' => 7.87,
        'currencyCode' => 'THB',
        'fxAmount' => 390.5,
        'fxCurrencyCode' => 'MMK',
        'fxRate' => 0.0201619,
    ]);

    notifyPayment($this->payment)->assertOk();

    expect($this->order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($this->payment->refresh()->response)->toMatchArray(['amount' => 7.87, 'fxAmount' => 390.5]);
});

it('handles repeated notifications once', function () {
    fakeInquiry($this->payment);

    notifyPayment($this->payment)->assertOk();
    notifyPayment($this->payment)->assertOk();

    Notification::assertSentToTimes($this->order->user, OrderConfirmation::class, 1);
});

it('cancels the order and releases the stock once when the payment fails', function (string $respCode) {
    fakeInquiry($this->payment, ['respCode' => $respCode]);

    notifyPayment($this->payment)->assertOk();
    notifyPayment($this->payment)->assertOk();

    expect($this->order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($this->payment->refresh()->status)->toBe(PaymentStatus::Failed)
        ->and($this->sku->refresh()->stock)->toBe(5);
    Notification::assertNotSentTo($this->order->user, OrderConfirmation::class);
    Notification::assertSentToTimes($this->order->user, OrderStatusUpdate::class, 1);
})->with(['cancelled' => '0003', 'declined' => '4051']);

it('keeps the order waiting when the result is not final', function (string $respCode) {
    fakeInquiry($this->payment, ['respCode' => $respCode]);

    notifyPayment($this->payment)->assertOk();

    expect($this->order->refresh()->status)->toBe(OrderStatus::PendingPayment)
        ->and($this->sku->refresh()->stock)->toBe(3);
    Notification::assertNothingSent();
})->with(['pending' => '0001', 'in progress' => '2001', 'not found' => '2002', 'system error' => '0999']);

it('does not mark the order paid when the payment does not match', function (array $overrides) {
    fakeInquiry($this->payment, $overrides);

    notifyPayment($this->payment)->assertOk();

    expect($this->order->refresh()->status)->toBe(OrderStatus::PendingPayment)
        ->and($this->payment->refresh())->status->toBe(PaymentStatus::Pending)->tran_ref->toBe('4242424');
    Notification::assertNothingSent();
})->with([
    'amount' => [['amount' => 390.49]],
    'currency' => [['currencyCode' => 'USD']],
    'invoice' => [['invoiceNo' => 'INV0']],
    'converted amount' => [['currencyCode' => 'THB', 'fxAmount' => 390.49, 'fxCurrencyCode' => 'MMK']],
    'converted currency' => [['currencyCode' => 'THB', 'fxAmount' => 390.5, 'fxCurrencyCode' => 'USD']],
    'converted without the original amount' => [['fxCurrencyCode' => 'MMK']],
]);

it('records a payment for a closed order without reviving it', function (OrderStatus $status) {
    $this->order->update(['status' => $status]);
    $this->payment->update(['status' => PaymentStatus::Expired]);
    fakeInquiry($this->payment);

    notifyPayment($this->payment)->assertOk();

    expect($this->order->refresh()->status)->toBe($status)
        ->and($this->payment->refresh()->status)->toBe(PaymentStatus::Paid)
        ->and($this->sku->refresh()->stock)->toBe(3);
    Notification::assertNothingSent();
})->with([OrderStatus::Expired, OrderStatus::Cancelled]);

it('rejects notifications that 2C2P did not sign', function (Closure $send) {
    Http::fake();

    $send($this->payment)->assertStatus(400);

    expect($this->order->refresh()->status)->toBe(OrderStatus::PendingPayment);
    Http::assertNothingSent();
})->with([
    'wrong secret' => [fn (Payment $payment) => notifyPayment($payment, 'wrong-secret')],
    'another merchant' => [fn (Payment $payment) => notifyPayment($payment, merchantId: 'JT02')],
    'not a token' => [fn () => test()->postJson(route('payments.twoc2p.webhook'), ['payload' => 'abc'])],
    'nothing' => [fn () => test()->postJson(route('payments.twoc2p.webhook'))],
    'no algorithm' => [function (Payment $payment) {
        $encode = fn (array $data): string => rtrim(strtr(base64_encode((string) json_encode($data)), '+/', '-_'), '=');

        return test()->postJson(route('payments.twoc2p.webhook'), [
            'payload' => $encode(['alg' => 'none']).'.'.$encode(['merchantID' => 'JT01', 'invoiceNo' => $payment->invoice_no]).'.',
        ]);
    }],
]);

it('rejects everything while no secret is configured', function () {
    config(['services.twoc2p.secret_key' => null]);

    notifyPayment($this->payment, '')->assertServerError();

    expect($this->order->refresh()->status)->toBe(OrderStatus::PendingPayment);
});

it('answers 404 for unknown invoices', function () {
    notifyPayment(Payment::factory()->make(['order_id' => $this->order->id]))->assertNotFound();
});

it('sends returning customers to the order without changing it', function (string $method) {
    Http::fake();

    $this->{$method}(route('payments.twoc2p.return', $this->order->number), ['paymentResponse' => 'anything'])
        ->assertStatus(303)
        ->assertRedirect(route('orders.show', ['order' => $this->order->number, 'returned' => 1]));

    expect($this->order->refresh()->status)->toBe(OrderStatus::PendingPayment);
    Http::assertNothingSent();
})->with(['get', 'post']);

it('needs no session or CSRF token on the 2C2P routes only', function () {
    $middleware = fn (string $name): array => app('router')->gatherRouteMiddleware(app('router')->getRoutes()->getByName($name));

    expect($middleware('payments.twoc2p.webhook'))->toBe([])
        ->and($middleware('payments.twoc2p.return'))->toBe([])
        ->and($middleware('checkout.store'))->not->toBe([]);
});

it('queues and renders the emails', function () {
    $item = $this->order->items()->sole();
    $confirmation = new OrderConfirmation($this->order);

    expect($confirmation)->toBeInstanceOf(ShouldQueue::class)
        ->and((string) $confirmation->toMail($this->order->user)->render())
        ->toContain($this->order->number, $item->product_name, '390.50 Ks');

    foreach (OrderStatus::cases() as $status) {
        $update = new OrderStatusUpdate($this->order, $status);

        expect($update)->toBeInstanceOf(ShouldQueue::class)
            ->and((string) $update->toMail($this->order->user)->render())->toContain($this->order->number);
    }
});
