<?php

namespace App\Http\Controllers\Shop\Concerns;

use App\Actions\Orders\StartPayment;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

trait RedirectsToPayment
{
    /**
     * Send the customer to the hosted payment page, or to the order page when
     * it cannot be opened, so that they can try again from there.
     */
    protected function redirectToPayment(Order $order, StartPayment $startPayment): Response
    {
        try {
            return Inertia::location($startPayment->handle($order));
        } catch (PaymentGatewayException $exception) {
            report($exception);

            return to_route('orders.show', $order)
                ->with('error', __('The payment page could not be opened. Please try again in a moment.'));
        }
    }
}
