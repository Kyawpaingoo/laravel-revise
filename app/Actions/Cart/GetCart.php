<?php

namespace App\Actions\Cart;

use App\Actions\Catalog\ListStoreCategories;
use App\Models\Sku;
use App\Models\User;
use App\Services\CartStorage;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * @phpstan-type CartLine array{
 *     sku_id: int,
 *     product_name: string,
 *     product_slug: string,
 *     image_url: string|null,
 *     option_labels: list<array{name: string, value: string}>,
 *     unit_price_cents: int,
 *     quantity: int,
 *     max_quantity: int,
 *     line_total_cents: int,
 *     is_available: bool,
 * }
 * @phpstan-type CartSummary array{
 *     lines: list<CartLine>,
 *     subtotal_cents: int,
 *     shipping_cents: int,
 *     total_cents: int,
 *     can_checkout: bool,
 * }
 */
class GetCart
{
    public function __construct(
        protected CartStorage $storage,
        protected ListStoreCategories $listStoreCategories,
    ) {}

    /**
     * Get the cart with current prices and stock.
     *
     * Products that can no longer be bought stay listed, so customers see why
     * they cannot check out, but do not count towards the totals.
     *
     * @return CartSummary
     */
    public function handle(?User $user): array
    {
        $quantities = $this->storage->quantities($user);
        $visibleCategoryIds = array_column($this->listStoreCategories->handle(), 'id');

        $skus = Sku::query()
            ->whereKey(array_keys($quantities))
            ->with([
                'product' => fn (Relation $product) => $product->withTrashed(),
                'product.images' => fn (Relation $images) => $images->limit(1),
                'optionValues.option',
            ])
            ->get()
            ->keyBy('id');

        $lines = [];
        $subtotal = 0;
        $canCheckout = true;

        foreach ($quantities as $skuId => $quantity) {
            $sku = $skus->get($skuId);

            if ($sku === null) {
                $this->storage->remove($user, $skuId);

                continue;
            }

            $isAvailable = $sku->isPurchasableIn($visibleCategoryIds);
            $maxQuantity = $isAvailable ? min($sku->stock, SetCartQuantity::MAX_QUANTITY) : 0;
            $lineTotal = $sku->price_cents * $quantity;

            if ($isAvailable) {
                $subtotal += $lineTotal;
            }

            $canCheckout = $canCheckout && $quantity <= $maxQuantity;

            $lines[] = [
                'sku_id' => $sku->id,
                'product_name' => $sku->product->name,
                'product_slug' => $sku->product->slug,
                'image_url' => $sku->product->images->first()?->url(),
                'option_labels' => $sku->optionLabels(),
                'unit_price_cents' => $sku->price_cents,
                'quantity' => $quantity,
                'max_quantity' => $maxQuantity,
                'line_total_cents' => $lineTotal,
                'is_available' => $isAvailable,
            ];
        }

        $shipping = config()->integer('shop.shipping_cents');

        return [
            'lines' => $lines,
            'subtotal_cents' => $subtotal,
            'shipping_cents' => $shipping,
            'total_cents' => $subtotal + $shipping,
            'can_checkout' => $canCheckout && $lines !== [],
        ];
    }
}
