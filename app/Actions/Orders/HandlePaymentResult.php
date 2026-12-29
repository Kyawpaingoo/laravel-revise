<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentOutcome;
use App\Enums\PaymentStatus;
use App\Events\OrderPaid;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HandlePaymentResult
{
    public function __construct(protected CloseUnpaidOrder $closeUnpaidOrder) {}

    /**
     * Apply the payment result confirmed by the gateway to the order.
     *
     * Safe to call more than once with the same result, because the gateway may
     * send a notification repeatedly.
     */
    public function handle(Payment $payment, PaymentResult $result): void
    {
        DB::transaction(function () use ($payment, $result): void {
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);
            $payment = $order->payment()->firstOrFail();

            if ($payment->status === PaymentStatus::Paid) {
                return;
            }

            $context = [
                'order_id' => $order->id,
                'payment_id' => $payment->id,
                'resp_code' => $result->respCode,
                'tran_ref' => $result->tranRef,
            ];

            $payment->fill([
                'tran_ref' => $result->tranRef,
                'resp_code' => $result->respCode,
                'channel_code' => $result->channelCode,
                'response' => $result->response,
            ])->save();

            match ($result->outcome) {
                PaymentOutcome::Paid => $this->markPaid($order, $payment, $result, $context),
                PaymentOutcome::Failed => $this->markFailed($order, $context),
                PaymentOutcome::Pending => Log::channel('orders')->info('Payment still pending.', $context),
            };
        });
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function markPaid(Order $order, Payment $payment, PaymentResult $result, array $context): void
    {
        if (! $result->matches($payment)) {
            Log::channel('orders')->critical('Payment does not match the order, review it manually.', [
                ...$context,
                'expected_cents' => $payment->amount_cents,
                'received_cents' => $result->amountCents,
            ]);

            return;
        }

        $payment->update(['status' => PaymentStatus::Paid, 'paid_at' => now()]);

        if ($order->status !== OrderStatus::PendingPayment) {
            Log::channel('orders')->critical('Payment received for a closed order, review it manually.', [
                ...$context,
                'status' => $order->status->value,
            ]);

            return;
        }

        $order->update(['status' => OrderStatus::Paid]);

        OrderPaid::dispatch($order);

        DB::afterCommit(fn () => Log::channel('orders')->info('Order paid.', $context));
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function markFailed(Order $order, array $context): void
    {
        Log::channel('orders')->notice('Payment failed.', $context);

        $this->closeUnpaidOrder->handle($order, OrderStatus::Cancelled, PaymentStatus::Failed);
    }
}
