<?php

namespace App\Listeners;

use App\Events\OrderStatusChanged;
use App\Notifications\OrderStatusUpdate;

class SendOrderStatusUpdate
{
    public function handle(OrderStatusChanged $event): void
    {
        $event->order->user?->notify(new OrderStatusUpdate($event->order, $event->order->status));
    }
}
