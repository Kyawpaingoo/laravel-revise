<?php

namespace App\Actions\Orders;

use App\Actions\Catalog\ListStoreCategories;
use App\Enums\OrderStatus;
use App\Events\OrderPlaced;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Sku;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-import-type ShippingAddress from Address
 */
class PlaceOrder
{
    public function __construct(
        protected ListStoreCategories $listStoreCategories,
        protected PaymentGateway $gateway,
    ) {}

    /**
     * Turn the user's cart into an order awaiting payment, reserving its stock.
     *
     * The cart row is locked first, so submitting the checkout twice places one
     * order. The SKU rows are locked in ID order, so that parallel checkouts
     * cannot oversell or deadlock.
     *
     * @param  ShippingAddress  $shippingAddress
     * @param  int  $expectedTotalCents  The total the customer agreed to pay.
     *
     * @throws ValidationException
     */
    public function handle(User $user, array $shippingAddress, int $expectedTotalCents, bool $saveAddress = false): Order
    {
        return DB::transaction(function () use ($user, $shippingAddress, $expectedTotalCents, $saveAddress): Order {
            $cart = Cart::query()->whereBelongsTo($user)->lockForUpdate()->first();
            $items = $cart?->items()->get() ?? new Collection;

            if ($cart === null || $items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => __('Your cart is empty.')]);
            }

            $skus = Sku::query()
                ->whereKey($items->pluck('sku_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->load(['product' => fn (Relation $product) => $product->withTrashed(), 'optionValues.option'])
                ->keyBy('id');

            $this->ensureInStock($user, $items, $skus);

            $lines = array_values($items->map(function (CartItem $item) use ($skus): array {
                $sku = $skus->findOrFail($item->sku_id);

                return [
                    'sku_id' => $sku->id,
                    'product_name' => $sku->product->name,
                    'sku_code' => $sku->code,
                    'option_labels' => $sku->optionLabels(),
                    'unit_price_cents' => $sku->price_cents,
                    'quantity' => $item->quantity,
                    'line_total_cents' => $sku->price_cents * $item->quantity,
                ];
            })->all());

            $subtotal = array_sum(array_column($lines, 'line_total_cents'));
            $shipping = config()->integer('shop.shipping_cents');

            if ($subtotal + $shipping !== $expectedTotalCents) {
                throw ValidationException::withMessages([
                    'cart' => __('Prices have changed. Check the new total and place your order again.'),
                ]);
            }

            $order = $user->orders()->create([
                'number' => $this->uniqueNumber(),
                'status' => OrderStatus::PendingPayment,
                'subtotal_cents' => $subtotal,
                'shipping_cents' => $shipping,
                'total_cents' => $subtotal + $shipping,
                'shipping_address' => $shippingAddress,
                'placed_at' => now(),
            ]);

            $order->items()->createMany($lines);
            $order->payment()->create([
                'gateway' => $this->gateway->name(),
                'amount_cents' => $order->total_cents,
                'currency' => $this->gateway->currency(),
                'invoice_no' => 'INV'.now()->format('ymd').Str::upper(Str::random(11)),
            ]);

            foreach ($items as $item) {
                $sku = $skus->findOrFail($item->sku_id);
                $sku->update(['stock' => $sku->stock - $item->quantity]);
            }

            $cart->items()->delete();

            if ($saveAddress) {
                $user->addresses()->create([
                    ...$shippingAddress,
                    'is_default' => $user->addresses()->doesntExist(),
                ]);
            }

            OrderPlaced::dispatch($order);

            DB::afterCommit(fn () => Log::channel('orders')->info('Order placed, stock reserved.', [
                'order_id' => $order->id,
                'user_id' => $user->id,
                'total_cents' => $order->total_cents,
                'quantities' => array_column($lines, 'quantity', 'sku_id'),
            ]));

            return $order;
        });
    }

    /**
     * @param  Collection<int, CartItem>  $items
     * @param  Collection<int, Sku>  $skus
     *
     * @throws ValidationException
     */
    protected function ensureInStock(User $user, Collection $items, Collection $skus): void
    {
        $visibleCategoryIds = array_column($this->listStoreCategories->handle(), 'id');

        $rejected = $items->reject(function (CartItem $item) use ($skus, $visibleCategoryIds): bool {
            $sku = $skus->find($item->sku_id);

            return $sku !== null && $sku->isPurchasableIn($visibleCategoryIds) && $sku->stock >= $item->quantity;
        });

        if ($rejected->isEmpty()) {
            return;
        }

        Log::channel('orders')->notice('Checkout rejected: not enough stock or not for sale.', [
            'user_id' => $user->id,
            'sku_ids' => $rejected->pluck('sku_id')->all(),
        ]);

        throw ValidationException::withMessages([
            'cart' => __('Some products in your cart are no longer available in the quantity you want. Update your cart and try again.'),
        ]);
    }

    protected function uniqueNumber(): string
    {
        do {
            $number = 'ORD-'.now()->format('ymd').'-'.Str::upper(Str::random(8));
        } while (Order::query()->where('number', $number)->exists());

        return $number;
    }
}
