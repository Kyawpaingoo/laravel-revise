<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Observers\OrderObserver;
use App\Support\DateRange;
use Carbon\CarbonImmutable;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @phpstan-import-type ShippingAddress from Address
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $number
 * @property OrderStatus $status
 * @property int $subtotal_cents
 * @property int $shipping_cents
 * @property int $total_cents
 * @property ShippingAddress $shipping_address
 * @property CarbonImmutable $placed_at
 * @property CarbonImmutable|null $created_at
 * @property-read User|null $user
 * @property-read Collection<int, OrderItem> $items
 * @property-read Payment|null $payment
 */
#[ObservedBy(OrderObserver::class)]
#[Fillable(['number', 'status', 'subtotal_cents', 'shipping_cents', 'total_cents', 'shipping_address', 'placed_at'])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal_cents' => 'integer',
            'shipping_cents' => 'integer',
            'total_cents' => 'integer',
            'shipping_address' => 'array',
            'placed_at' => 'immutable_datetime',
        ];
    }

    /**
     * Get the customer, unless the account was deactivated.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get what was bought.
     *
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /**
     * Get the order's payment.
     *
     * @return HasOne<Payment, $this>
     */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /**
     * Only orders that count as sales. Unpaid and cancelled ones do not.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function sales(Builder $query): void
    {
        $query->whereIn('status', OrderStatus::sales());
    }

    /**
     * Only orders placed within the range.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function placedWithin(Builder $query, DateRange $range): void
    {
        $query->where('placed_at', '>=', $range->startsAt())->where('placed_at', '<', $range->endsBefore());
    }

    /**
     * Get when the order expires if it is still unpaid.
     */
    public function expiresAt(): CarbonImmutable
    {
        return $this->placed_at->addMinutes(config()->integer('shop.payment_expires_minutes'));
    }

    /**
     * Determine whether the customer can still pay for the order.
     */
    public function isPayable(): bool
    {
        return $this->status === OrderStatus::PendingPayment && $this->expiresAt()->isFuture();
    }
}
