<?php

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\JsonWebToken;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\TwoC2PGateway;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    configureTwoC2P();
    $this->order = Order::factory()->create(['total_cents' => 139050, 'placed_at' => '2026-12-29 14:00:00']);
    $this->payment = Payment::factory()->for($this->order)->create();
});

it('is the payment gateway of the app', function () {
    expect(app(PaymentGateway::class))->toBeInstanceOf(TwoC2PGateway::class);
});

it('requests a payment page for the amount in baht', function () {
    fakeTwoC2P(['paymentToken' => ['respCode' => '0000', 'paymentToken' => 'token', 'webPaymentUrl' => 'https://pay.test/token']]);

    expect(app(PaymentGateway::class)->createPayment($this->payment))
        ->token->toBe('token')
        ->url->toBe('https://pay.test/token');

    Http::assertSent(fn ($request) => $request->url() === 'https://2c2p.test/payment/4.3/paymentToken'
        && (new JsonWebToken('test-secret'))->decode($request['payload']) === [
            'merchantID' => 'JT01',
            'invoiceNo' => $this->payment->invoice_no,
            'description' => "Order {$this->order->number}",
            'amount' => 1390.5,
            'currencyCode' => 'THB',
            'paymentExpiry' => '2026-12-29 21:30:00',
            'frontendReturnUrl' => route('payments.twoc2p.return', $this->order->number),
            'backendReturnUrl' => route('payments.twoc2p.webhook'),
        ]);
});

it('sends payment notifications to the configured address', function () {
    config(['services.twoc2p.backend_return_url' => 'https://tunnel.test/payments/2c2p/webhook']);
    fakeTwoC2P(['paymentToken' => ['respCode' => '0000', 'paymentToken' => 'token', 'webPaymentUrl' => 'https://pay.test/token']]);

    app(PaymentGateway::class)->createPayment($this->payment);

    Http::assertSent(fn ($request) => (new JsonWebToken('test-secret'))->decode($request['payload'])['backendReturnUrl'] === 'https://tunnel.test/payments/2c2p/webhook');
});

it('fails when 2C2P refuses or cannot be trusted', function (Closure $response) {
    Http::fake(['*' => $response()]);

    expect(fn () => app(PaymentGateway::class)->createPayment($this->payment))->toThrow(PaymentGatewayException::class);
})->with([
    'plain error' => [fn () => Http::response(['respCode' => '9042', 'respDesc' => 'Invalid merchant'])],
    'signed error' => [fn () => Http::response(['payload' => (new JsonWebToken('test-secret'))->encode(['respCode' => '9999'])])],
    'wrong signature' => [fn () => Http::response(['payload' => (new JsonWebToken('other'))->encode([
        'respCode' => '0000', 'paymentToken' => 'x', 'webPaymentUrl' => 'https://evil.test',
    ])])],
    'server error' => [fn () => Http::response(status: 503)],
    'no connection' => [fn () => Http::failedConnection()],
]);

it('converts amounts back to satang exactly', function (int|float|string $amount, int $cents) {
    fakeTwoC2P(['paymentInquiry' => ['invoiceNo' => 'INV1', 'respCode' => '0000', 'amount' => $amount]]);

    expect(app(PaymentGateway::class)->inquire($this->payment)->amountCents)->toBe($cents);
})->with([
    [1390.5, 139050],
    [19.99, 1999],
    [1000, 100000],
    ['000000001390.50000', 139050],
]);

it('verifies a token signed by another implementation', function () {
    $token = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiIxMjM0NTY3ODkwIiwibmFtZSI6IkpvaG4gRG9lIiwiaWF0IjoxNTE2MjM5MDIyfQ.SflKxwRJSMeKKF2QT4fwpMeJf36POk6yJV_adQssw5c';

    expect((new JsonWebToken('your-256-bit-secret'))->decode($token)['name'])->toBe('John Doe');
});
