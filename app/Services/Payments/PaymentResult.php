<?php

namespace App\Services\Payments;

use App\Enums\PaymentOutcome;
use App\Models\Payment;

final readonly class PaymentResult
{
    /**
     * @param  array<string, scalar|null>  $response  The gateway's answer without any card data.
     */
    public function __construct(
        public PaymentOutcome $outcome,
        public string $invoiceNo,
        public ?int $amountCents,
        public ?string $currency,
        public string $respCode,
        public ?string $tranRef = null,
        public ?string $channelCode = null,
        public array $response = [],
    ) {}

    /**
     * Determine whether the result is for exactly what the payment asks for.
     */
    public function matches(Payment $payment): bool
    {
        return $this->invoiceNo === $payment->invoice_no
            && $this->amountCents === $payment->amount_cents
            && $this->currency === $payment->currency;
    }
}
