<?php

namespace App\Jobs;

use App\Actions\Orders\HandlePaymentResult;
use App\Models\Payment;
use App\Services\Payments\PaymentGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Asks the gateway for the result of a payment it sent a notification about.
 *
 * Queued so that a failed inquiry is retried here, instead of relying on the
 * gateway to send the notification again.
 */
class ConfirmPayment implements ShouldQueue
{
    use Queueable;

    public int $tries = 6;

    public function __construct(public Payment $payment) {}

    /**
     * Get the seconds to wait before each retry.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 30, 60, 120, 300];
    }

    public function handle(PaymentGateway $gateway, HandlePaymentResult $handlePaymentResult): void
    {
        $handlePaymentResult->handle($this->payment, $gateway->inquire($this->payment));
    }

    public function failed(?Throwable $exception): void
    {
        Log::channel('orders')->critical('Payment could not be confirmed, review it manually.', [
            'order_id' => $this->payment->order_id,
            'payment_id' => $this->payment->id,
            'exception' => $exception?->getMessage(),
        ]);
    }
}
