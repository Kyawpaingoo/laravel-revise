<?php

namespace App\Http\Controllers\Shop;

use App\Actions\Cart\AddToCart;
use App\Actions\Cart\SetCartQuantity;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\StoreCartItemRequest;
use App\Http\Requests\Shop\UpdateCartItemRequest;
use App\Services\CartStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartItemController extends Controller
{
    /**
     * Add a SKU to the cart.
     */
    public function store(StoreCartItemRequest $request, AddToCart $addToCart): RedirectResponse
    {
        $addToCart->handle($request->user(), $request->integer('sku_id'), $request->integer('quantity'));

        return back()->with('status', __('Added to your cart.'));
    }

    /**
     * Change the quantity of a SKU in the cart.
     */
    public function update(UpdateCartItemRequest $request, int $skuId, SetCartQuantity $setCartQuantity): RedirectResponse
    {
        $setCartQuantity->handle($request->user(), $skuId, $request->integer('quantity'));

        return back();
    }

    /**
     * Remove a SKU from the cart.
     */
    public function destroy(Request $request, int $skuId, CartStorage $storage): RedirectResponse
    {
        $storage->remove($request->user(), $skuId);

        return back();
    }
}
