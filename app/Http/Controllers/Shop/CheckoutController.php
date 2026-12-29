<?php

namespace App\Http\Controllers\Shop;

use App\Actions\Cart\GetCart;
use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\StartPayment;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Shop\Concerns\RedirectsToPayment;
use App\Http\Requests\Shop\StoreOrderRequest;
use App\Models\Address;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CheckoutController extends Controller
{
    use RedirectsToPayment;

    /**
     * Show the checkout, or the cart when it cannot be checked out as it is.
     */
    public function create(#[CurrentUser] User $user, GetCart $getCart): Response|RedirectResponse
    {
        $cart = $getCart->handle($user);

        if (! $cart['can_checkout']) {
            return to_route('cart.show');
        }

        return Inertia::render('shop/checkout', [
            'contents' => $cart,
            'addresses' => $user->addresses()->get()->map(fn (Address $address): array => [
                'id' => $address->id,
                ...$address->toShippingAddress(),
            ]),
            'expiresMinutes' => config()->integer('shop.payment_expires_minutes'),
        ]);
    }

    /**
     * Place the order and send the customer to the payment page.
     */
    public function store(StoreOrderRequest $request, #[CurrentUser] User $user, PlaceOrder $placeOrder, StartPayment $startPayment): HttpResponse
    {
        $order = $placeOrder->handle(
            $user,
            $request->shippingAddress($user),
            $request->integer('expected_total_cents'),
            $request->shouldSaveAddress(),
        );

        return $this->redirectToPayment($order, $startPayment);
    }
}
