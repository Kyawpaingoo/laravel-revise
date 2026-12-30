<?php

use App\Actions\Orders\ExpireUnpaidOrders;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Notifications\OrderStatusUpdate;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => Notification::fake());

it('expires orders unpaid for 30 minutes and releases their stock', function () {
    $this->freezeSecond();
    $sku = sellableSku(['stock' => 3]);
    $order = Order::factory()->create(['placed_at' => now()->subMinutes(30)]);
    OrderItem::factory()->for($order)->create(['sku_id' => $sku->id, 'quantity' => 2]);
    OrderItem::factory()->for($order)->create(['sku_id' => null]);
    Payment::factory()->for($order)->create();

    expect(app(ExpireUnpaidOrders::class)->handle())->toBe(1)
        ->and(app(ExpireUnpaidOrders::class)->handle())->toBe(0)
        ->and($order->refresh()->status)->toBe(OrderStatus::Expired)
        ->and($order->payment->status)->toBe(PaymentStatus::Expired)
        ->and($sku->refresh()->stock)->toBe(5);

    Notification::assertSentToTimes($order->user, OrderStatusUpdate::class, 1);
});

it('leaves recent and paid orders alone', function () {
    $this->freezeSecond();
    $recent = Order::factory()->create(['placed_at' => now()->subMinutes(30)->addSecond()]);
    $paid = Order::factory()->paid()->create(['placed_at' => now()->subHour()]);

    expect(app(ExpireUnpaidOrders::class)->handle())->toBe(0)
        ->and($recent->refresh()->status)->toBe(OrderStatus::PendingPayment)
        ->and($paid->refresh()->status)->toBe(OrderStatus::Paid);
    Notification::assertNothingSent();
});

it('runs every minute', function () {
    $event = collect(app(Schedule::class)->events())
        ->sole(fn (Event $event): bool => $event->description === 'orders:expire-unpaid');

    expect($event->expression)->toBe('* * * * *');
});
