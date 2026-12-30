<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Throwable;

class ExpireUnpaidOrders
{
    public function __construct(protected CloseUnpaidOrder $closeUnpaidOrder) {}

    /**
     * Expire the orders that were not paid in time.
     *
     * Each order has its own transaction, so one that fails does not hold up
     * the others and is retried on the next run.
     *
     * @return int The number of expired orders.
     */
    public function handle(): int
    {
        $count = 0;

        Order::query()
            ->where('status', OrderStatus::PendingPayment)
            ->where('placed_at', '<=', now()->subMinutes(config()->integer('shop.payment_expires_minutes')))
            ->eachById(function (Order $order) use (&$count): void {
                try {
                    $count += (int) $this->closeUnpaidOrder->handle($order, OrderStatus::Expired, PaymentStatus::Expired);
                } catch (Throwable $exception) {
                    report($exception);
                }
            });

        return $count;
    }
}
