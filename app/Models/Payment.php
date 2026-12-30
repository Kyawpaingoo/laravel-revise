<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Carbon\CarbonImmutable;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property string $gateway
 * @property PaymentStatus $status
 * @property int $amount_cents
 * @property string $currency
 * @property string $invoice_no
 * @property string|null $payment_token
 * @property string|null $payment_url
 * @property string|null $tran_ref
 * @property string|null $resp_code
 * @property string|null $channel_code
 * @property CarbonImmutable|null $paid_at
 * @property array<string, scalar|null>|null $response
 * @property-read Order $order
 */
#[Fillable(['gateway', 'status', 'amount_cents', 'currency', 'invoice_no', 'payment_token', 'payment_url', 'tran_ref', 'resp_code', 'channel_code', 'paid_at', 'response'])]
#[Hidden(['payment_token', 'payment_url', 'response'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount_cents' => 'integer',
            'paid_at' => 'immutable_datetime',
            'response' => 'array',
        ];
    }

    /**
     * Get the order being paid for.
     *
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
