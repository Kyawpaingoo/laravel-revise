<?php

namespace App\Services\Payments;

use App\Enums\PaymentOutcome;
use App\Exceptions\InvalidPaymentNotificationException;
use App\Exceptions\PaymentGatewayException;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

/**
 * Takes payments on 2C2P's hosted payment page (API v4.3).
 *
 * @see https://developer.2c2p.com/docs/api-payment-token
 */
class TwoC2PGateway implements PaymentGateway
{
    protected const string CODE_SUCCESS = '0000';

    protected const string CODE_CANCELLED = '0003';

    /**
     * The response fields that are safe to store. Card fields, e.g. the masked
     * card number and card tokens, are left out on purpose.
     */
    protected const array STORED_FIELDS = [
        'invoiceNo',
        'amount',
        'currencyCode',
        'fxAmount',
        'fxCurrencyCode',
        'fxRate',
        'tranRef',
        'referenceNo',
        'approvalCode',
        'agentCode',
        'channelCode',
        'transactionDateTime',
        'respCode',
        'respDesc',
    ];

    /**
     * @param  string  $timezone  The timezone 2C2P reads the payment expiry in.
     * @param  string|null  $backendReturnUrl  The public webhook address, when it differs from the app's own, e.g. behind a tunnel.
     */
    public function __construct(
        protected string $merchantId,
        #[\SensitiveParameter] protected string $secretKey,
        protected string $baseUrl,
        protected string $currency,
        protected string $timezone,
        protected ?string $backendReturnUrl = null,
    ) {}

    public function name(): string
    {
        return '2c2p';
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function createPayment(Payment $payment): PaymentSession
    {
        $order = $payment->order;

        $response = $this->send('paymentToken', [
            'invoiceNo' => $payment->invoice_no,
            'description' => "Order {$order->number}",
            'amount' => $this->toDecimal($payment->amount_cents),
            'currencyCode' => $payment->currency,
            'paymentExpiry' => $order->expiresAt()->setTimezone($this->timezone)->format('Y-m-d H:i:s'),
            'frontendReturnUrl' => route('payments.twoc2p.return', $order->number),
            'backendReturnUrl' => $this->backendReturnUrl ?: route('payments.twoc2p.webhook'),
        ]);

        $token = $this->text($response, 'paymentToken');
        $url = $this->text($response, 'webPaymentUrl');

        if ($this->text($response, 'respCode') !== self::CODE_SUCCESS || $token === null || $url === null) {
            throw $this->refused('paymentToken', $response);
        }

        return new PaymentSession($token, $url);
    }

    public function verifyNotification(string $payload): string
    {
        try {
            $claims = $this->jwt()->decode($payload);
        } catch (UnexpectedValueException $exception) {
            throw new InvalidPaymentNotificationException($exception->getMessage(), previous: $exception);
        }

        $invoiceNo = $this->text($claims, 'invoiceNo');

        if ($invoiceNo === null || $this->text($claims, 'merchantID') !== $this->merchantId) {
            throw new InvalidPaymentNotificationException('The notification is not for this merchant or has no invoice number.');
        }

        return $invoiceNo;
    }

    public function inquire(Payment $payment): PaymentResult
    {
        $response = $this->send('paymentInquiry', ['invoiceNo' => $payment->invoice_no]);
        $respCode = $this->text($response, 'respCode');

        if ($respCode === null) {
            throw $this->refused('paymentInquiry', $response);
        }

        // When 2C2P converts to the merchant's own currency, `amount` is the
        // converted one and the fx fields hold what the order asked for.
        $fxCurrency = $this->text($response, 'fxCurrencyCode');
        $amount = $response[$fxCurrency === null ? 'amount' : 'fxAmount'] ?? null;

        return new PaymentResult(
            outcome: $this->outcome($respCode),
            invoiceNo: $this->text($response, 'invoiceNo') ?? '',
            amountCents: is_numeric($amount) ? $this->toCents($amount) : null,
            currency: $fxCurrency ?? $this->text($response, 'currencyCode'),
            respCode: $respCode,
            tranRef: $this->text($response, 'tranRef'),
            channelCode: $this->text($response, 'channelCode'),
            response: array_filter(Arr::only($response, self::STORED_FIELDS), fn (mixed $value): bool => is_scalar($value)),
        );
    }

    /**
     * Only cancellations and issuer declines (4xxx) are final failures. Other
     * codes also cover payments in progress and system errors, so those orders
     * keep their stock until they expire.
     */
    protected function outcome(string $respCode): PaymentOutcome
    {
        return match (true) {
            $respCode === self::CODE_SUCCESS => PaymentOutcome::Paid,
            $respCode === self::CODE_CANCELLED, preg_match('/\A4\d{3}\z/', $respCode) === 1 => PaymentOutcome::Failed,
            default => PaymentOutcome::Pending,
        };
    }

    /**
     * Send a signed request and get the claims of the signed response.
     *
     * @param  array<string, mixed>  $claims
     * @return array<string, mixed>
     *
     * @throws PaymentGatewayException
     */
    protected function send(string $endpoint, array $claims): array
    {
        $jwt = $this->jwt();

        try {
            $body = Http::baseUrl($this->baseUrl)
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post($endpoint, ['payload' => $jwt->encode(['merchantID' => $this->merchantId, ...$claims])])
                ->throw()
                ->json();
        } catch (ConnectionException|RequestException $exception) {
            throw new PaymentGatewayException("The 2C2P {$endpoint} request failed.", previous: $exception);
        }

        $payload = is_array($body) ? $this->text($body, 'payload') : null;

        // Rejected requests are answered with plain, unsigned JSON.
        if ($payload === null) {
            throw $this->refused($endpoint, is_array($body) ? $body : []);
        }

        try {
            return $jwt->decode($payload);
        } catch (UnexpectedValueException $exception) {
            throw new PaymentGatewayException("The 2C2P {$endpoint} response could not be verified.", previous: $exception);
        }
    }

    /**
     * @param  array<array-key, mixed>  $response
     */
    protected function refused(string $endpoint, array $response): PaymentGatewayException
    {
        return new PaymentGatewayException(sprintf(
            '2C2P refused the %s request: %s %s',
            $endpoint,
            $this->text($response, 'respCode') ?? 'no code',
            $this->text($response, 'respDesc') ?? '',
        ));
    }

    /**
     * @throws PaymentGatewayException
     */
    protected function jwt(): JsonWebToken
    {
        // Anyone could sign notifications for an empty secret.
        if ($this->merchantId === '' || $this->secretKey === '') {
            throw new PaymentGatewayException('The 2C2P merchant ID or secret key is not configured.');
        }

        return new JsonWebToken($this->secretKey);
    }

    protected function toDecimal(int $cents): float
    {
        return $cents / 100;
    }

    protected function toCents(int|float|string $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    protected function text(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return is_scalar($value) && (string) $value !== '' ? (string) $value : null;
    }
}
