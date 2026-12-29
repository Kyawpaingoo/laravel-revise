<?php

namespace App\Actions\Cart;

use App\Models\User;
use App\Services\CartStorage;
use Illuminate\Validation\ValidationException;

class AddToCart
{
    public function __construct(
        protected CartStorage $storage,
        protected SetCartQuantity $setCartQuantity,
    ) {}

    /**
     * Add units of a SKU to the ones already in the cart.
     *
     * @throws ValidationException
     */
    public function handle(?User $user, int $skuId, int $quantity): void
    {
        $inCart = $this->storage->quantities($user)[$skuId] ?? 0;

        $this->setCartQuantity->handle($user, $skuId, $inCart + $quantity);
    }
}
