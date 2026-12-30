<?php

namespace App\Actions\Orders;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Services\Payments\PaymentGateway;
use Illuminate\Support\Facades\Log;

class StartPayment
{
    public function __construct(protected PaymentGateway $gateway) {}

    /**
     * Get the URL of the hosted page where the customer pays for the order.
     *
     * The same page is reused when the customer comes back to pay later.
     *
     * @throws PaymentGatewayException
     */
    public function handle(Order $order): string
    {
        $payment = $order->payment()->firstOrFail()->setRelation('order', $order);

        if ($payment->payment_url !== null) {
            return $payment->payment_url;
        }

        $session = $this->gateway->createPayment($payment);

        $payment->update([
            'payment_token' => $session->token,
            'payment_url' => $session->url,
        ]);

        Log::channel('orders')->info('Payment started.', [
            'order_id' => $order->id,
            'payment_id' => $payment->id,
        ]);

        return $session->url;
    }
}
