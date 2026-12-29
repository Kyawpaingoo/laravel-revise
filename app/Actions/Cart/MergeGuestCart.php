<?php

namespace App\Actions\Cart;

use App\Models\Sku;
use App\Models\User;
use App\Services\CartStorage;
use Illuminate\Support\Facades\DB;

class MergeGuestCart
{
    public function __construct(protected CartStorage $storage) {}

    /**
     * Move the guest cart into the user's cart, adding up the quantities.
     *
     * Quantities are limited to the stock, but never below what the user's
     * cart already held, so that logging in does not take anything out of it.
     */
    public function handle(User $user): void
    {
        $guestQuantities = $this->storage->pullGuestQuantities();

        if ($guestQuantities === []) {
            return;
        }

        DB::transaction(function () use ($user, $guestQuantities): void {
            $userQuantities = $this->storage->quantities($user);
            $stocks = Sku::query()->whereKey(array_keys($guestQuantities))->pluck('stock', 'id');

            foreach ($guestQuantities as $skuId => $guestQuantity) {
                $userQuantity = $userQuantities[$skuId] ?? 0;
                $limit = min((int) $stocks->get($skuId, 0), SetCartQuantity::MAX_QUANTITY);
                $quantity = max($userQuantity, min($userQuantity + $guestQuantity, $limit));

                if ($quantity > $userQuantity) {
                    $this->storage->put($user, $skuId, $quantity);
                }
            }
        });
    }
}
