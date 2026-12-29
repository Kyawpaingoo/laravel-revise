<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Models\Sku;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CloseUnpaidOrder
{
    /**
     * Cancel or expire an order that was never paid and release its stock.
     *
     * Does nothing when the order is no longer awaiting payment.
     *
     * @return bool Whether the order was closed.
     */
    public function handle(Order $order, OrderStatus $status, PaymentStatus $paymentStatus): bool
    {
        return DB::transaction(function () use ($order, $status, $paymentStatus): bool {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== OrderStatus::PendingPayment) {
                return false;
            }

            $order->update(['status' => $status]);
            $order->payment?->update(['status' => $paymentStatus]);

            $quantities = $order->items()->whereNotNull('sku_id')->pluck('quantity', 'sku_id');

            Sku::query()
                ->whereKey($quantities->keys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->each(fn (Sku $sku) => $sku->update(['stock' => $sku->stock + $quantities[$sku->id]]));

            OrderStatusChanged::dispatch($order);

            DB::afterCommit(fn () => Log::channel('orders')->info('Unpaid order closed, stock released.', [
                'order_id' => $order->id,
                'status' => $status->value,
                'quantities' => $quantities->all(),
            ]));

            return true;
        });
    }
}
