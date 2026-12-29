<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class TwoC2PReturnController extends Controller
{
    /**
     * Send a customer coming back from 2C2P to their order.
     *
     * 2C2P posts here from its own site, so browsers leave out the session
     * cookie. The redirect turns that into a normal visit with a session. What
     * 2C2P posted is ignored, because the browser could have changed it.
     */
    public function __invoke(string $orderNumber): RedirectResponse
    {
        return to_route('orders.show', ['order' => $orderNumber, 'returned' => 1], 303);
    }
}
