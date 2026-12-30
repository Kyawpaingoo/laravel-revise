<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;

#[Tries(5)]
#[Backoff([30, 60, 300, 900])]
class OrderStatusUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The status is passed separately, because the order may have moved on by
     * the time the queue sends the email.
     */
    public function __construct(public Order $order, public OrderStatus $status) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $number = ['number' => $this->order->number];

        [$subject, $message] = match ($this->status) {
            OrderStatus::PendingPayment => [__('Order :number is awaiting payment', $number), __('We are waiting for your payment.')],
            OrderStatus::Paid => [__('Order :number is paid', $number), __('We received your payment.')],
            OrderStatus::Processing => [__('Order :number is being prepared', $number), __('We are preparing your order.')],
            OrderStatus::Shipped => [__('Order :number has shipped', $number), __('Your order is on its way.')],
            OrderStatus::Delivered => [__('Order :number was delivered', $number), __('Your order was delivered. Enjoy!')],
            OrderStatus::Cancelled => [__('Order :number was cancelled', $number), $this->cancelledMessage()],
            OrderStatus::Expired => [__('Order :number has expired', $number), __('We did not receive your payment in time, so your order has expired. If you still want the products, please place a new order.')],
        };

        return (new MailMessage)
            ->subject($subject)
            ->markdown('mail.orders.status-update', ['order' => $this->order, 'subject' => $subject, 'body' => $message]);
    }

    protected function cancelledMessage(): string
    {
        return $this->order->payment?->status === PaymentStatus::Paid
            ? __('Your order was cancelled. We received your payment and will contact you about your refund.')
            : __('Your order was cancelled. If you still want the products, please place a new order.');
    }
}
