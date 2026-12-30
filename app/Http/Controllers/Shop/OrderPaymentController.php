<?php

namespace App\Http\Controllers\Shop;

use App\Actions\Orders\StartPayment;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Shop\Concerns\RedirectsToPayment;
use App\Models\Order;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class OrderPaymentController extends Controller
{
    use RedirectsToPayment;

    /**
     * Send the customer to the payment page of an order placed earlier.
     */
    public function __invoke(Order $order, StartPayment $startPayment): Response
    {
        Gate::authorize('pay', $order);

        if (! $order->isPayable()) {
            return to_route('orders.show', $order)
                ->with('error', __('This order can no longer be paid.'));
        }

        return $this->redirectToPayment($order, $startPayment);
    }
}
