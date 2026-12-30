<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ChangeOrderStatus
{
    public function __construct(
        protected CloseUnpaidOrder $closeUnpaidOrder,
        protected ReleaseStock $releaseStock,
    ) {}

    /**
     * Move the order to its next status, or cancel it and release its stock.
     *
     * The order row is locked, so two admins cannot apply a step twice.
     * Cancelling a paid order does not refund it: that is done at the gateway.
     *
     * @throws ValidationException
     */
    public function handle(Order $order, OrderStatus $status, User $admin): void
    {
        DB::transaction(function () use ($order, $status, $admin): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $previous = $order->status;

            if (! in_array($status, $previous->next(), true)) {
                throw ValidationException::withMessages([
                    'status' => __('The order changed in the meantime. Check its current status and try again.'),
                ]);
            }

            if ($previous === OrderStatus::PendingPayment) {
                $this->closeUnpaidOrder->handle($order, $status, PaymentStatus::Expired);
            } else {
                $order->update(['status' => $status]);

                if ($status === OrderStatus::Cancelled) {
                    $this->releaseStock->handle($order);
                }

                OrderStatusChanged::dispatch($order);
            }

            DB::afterCommit(fn () => Log::channel('orders')->info('Order status changed by an admin.', [
                'order_id' => $order->id,
                'user_id' => $admin->id,
                'from' => $previous->value,
                'to' => $status->value,
            ]));
        });
    }
}
