<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    /**
     * Get the name that admins and customers see.
     */
    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => __('Awaiting payment'),
            self::Paid => __('Paid'),
            self::Processing => __('Processing'),
            self::Shipped => __('Shipped'),
            self::Delivered => __('Delivered'),
            self::Cancelled => __('Cancelled'),
            self::Expired => __('Expired'),
        };
    }

    /**
     * The statuses of orders that count as sales.
     *
     * @return list<self>
     */
    public static function sales(): array
    {
        return [self::Paid, self::Processing, self::Shipped, self::Delivered];
    }

    /**
     * The statuses an admin can move the order to.
     *
     * Only the payment gateway can mark an order as paid.
     *
     * @return list<self>
     */
    public function next(): array
    {
        return match ($this) {
            self::PendingPayment => [self::Cancelled],
            self::Paid => [self::Processing, self::Cancelled],
            self::Processing => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered],
            self::Delivered, self::Cancelled, self::Expired => [],
        };
    }
}
