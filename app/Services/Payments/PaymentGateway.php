<?php

namespace App\Services\Payments;

use App\Exceptions\InvalidPaymentNotificationException;
use App\Exceptions\PaymentGatewayException;
use App\Models\Payment;

interface PaymentGateway
{
    /**
     * Get the name stored on payments made through this gateway.
     */
    public function name(): string;

    /**
     * Get the currency payments are made in.
     */
    public function currency(): string;

    /**
     * Open a hosted payment page for the payment.
     *
     * @throws PaymentGatewayException
     */
    public function createPayment(Payment $payment): PaymentSession;

    /**
     * Verify a backend notification and get the invoice number it is about.
     *
     * @throws InvalidPaymentNotificationException
     * @throws PaymentGatewayException
     */
    public function verifyNotification(string $payload): string;

    /**
     * Ask the gateway for the payment's current result.
     *
     * @throws PaymentGatewayException
     */
    public function inquire(Payment $payment): PaymentResult;
}
