<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\User;
use Illuminate\Contracts\Session\Session;

/**
 * Reads and writes cart quantities: in the database for users, in the session
 * for guests (a null user).
 */
class CartStorage
{
    protected const string SESSION_KEY = 'cart';

    public function __construct(protected Session $session) {}

    /**
     * Get the quantities by SKU ID, in the order the SKUs were added.
     *
     * @return array<int, int>
     */
    public function quantities(?User $user): array
    {
        if ($user === null) {
            /** @var array<int, int> */
            return $this->session->get(self::SESSION_KEY, []);
        }

        return CartItem::query()
            ->whereRelation('cart', 'user_id', $user->id)
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (CartItem $item): array => [$item->sku_id => $item->quantity])
            ->all();
    }

    /**
     * Count the units in the cart.
     */
    public function count(?User $user): int
    {
        return array_sum($this->quantities($user));
    }

    /**
     * Set the quantity of a SKU, adding it when it is not in the cart yet.
     */
    public function put(?User $user, int $skuId, int $quantity): void
    {
        if ($user === null) {
            $quantities = $this->quantities(null);
            $quantities[$skuId] = $quantity;
            $this->session->put(self::SESSION_KEY, $quantities);

            return;
        }

        $user->cart()->createOrFirst()
            ->items()
            ->updateOrCreate(['sku_id' => $skuId], ['quantity' => $quantity]);
    }

    /**
     * Take a SKU out of the cart.
     */
    public function remove(?User $user, int $skuId): void
    {
        if ($user === null) {
            $quantities = $this->quantities(null);
            unset($quantities[$skuId]);
            $this->session->put(self::SESSION_KEY, $quantities);

            return;
        }

        CartItem::query()
            ->whereRelation('cart', 'user_id', $user->id)
            ->where('sku_id', $skuId)
            ->delete();
    }

    /**
     * Empty the guest cart and get what was in it.
     *
     * @return array<int, int>
     */
    public function pullGuestQuantities(): array
    {
        /** @var array<int, int> */
        return $this->session->pull(self::SESSION_KEY, []);
    }
}
