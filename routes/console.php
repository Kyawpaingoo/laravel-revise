<?php

use App\Actions\Orders\ExpireUnpaidOrders;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn (ExpireUnpaidOrders $expireUnpaidOrders): int => $expireUnpaidOrders->handle())
    ->name('orders:expire-unpaid')
    ->everyMinute()
    ->withoutOverlapping(10)
    ->onOneServer();
