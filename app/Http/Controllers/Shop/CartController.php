<?php

namespace App\Http\Controllers\Shop;

use App\Actions\Cart\GetCart;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    /**
     * Show the cart.
     */
    public function __invoke(Request $request, GetCart $getCart): Response
    {
        return Inertia::render('shop/cart', [
            'contents' => $getCart->handle($request->user()),
        ]);
    }
}
