<?php

namespace App\Actions\Cart;

use App\Actions\Catalog\ListStoreCategories;
use App\Models\Sku;
use App\Models\User;
use App\Services\CartStorage;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Validation\ValidationException;

class SetCartQuantity
{
    /**
     * The most units of one SKU a cart can hold.
     */
    public const int MAX_QUANTITY = 99;

    public function __construct(
        protected CartStorage $storage,
        protected ListStoreCategories $listStoreCategories,
    ) {}

    /**
     * Set how many units of a SKU are in the cart, checking that they can be bought.
     *
     * @throws ValidationException
     */
    public function handle(?User $user, int $skuId, int $quantity): void
    {
        $sku = Sku::query()
            ->with(['product' => fn (Relation $product) => $product->withTrashed()])
            ->find($skuId);
        $visibleCategoryIds = array_column($this->listStoreCategories->handle(), 'id');

        if ($sku === null || ! $sku->isPurchasableIn($visibleCategoryIds)) {
            throw ValidationException::withMessages([
                'quantity' => __('This product is no longer available.'),
            ]);
        }

        if ($sku->stock === 0) {
            throw ValidationException::withMessages([
                'quantity' => __('This product is out of stock.'),
            ]);
        }

        if ($quantity > $sku->stock) {
            throw ValidationException::withMessages([
                'quantity' => __('Only :stock in stock. Your cart cannot hold more than that.', ['stock' => $sku->stock]),
            ]);
        }

        if ($quantity > self::MAX_QUANTITY) {
            throw ValidationException::withMessages([
                'quantity' => __('You can buy at most :max of the same product.', ['max' => self::MAX_QUANTITY]),
            ]);
        }

        $this->storage->put($user, $skuId, $quantity);
    }
}
