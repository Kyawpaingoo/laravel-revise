<?php

namespace App\Listeners;

use App\Events\OrderPaid;
use App\Notifications\OrderConfirmation;

class SendOrderConfirmation
{
    public function handle(OrderPaid $event): void
    {
        $event->order->user?->notify(new OrderConfirmation($event->order));
    }
}
