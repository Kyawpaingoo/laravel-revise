---
paths:
    - 'app/Services/Payments/**'
---

# Payments

## Payments only through the PaymentGateway contract

All payment code goes through the `PaymentGateway` interface. v1 binds `TwoC2PGateway` (2C2P **sandbox**) in a service provider. Controllers and actions never call 2C2P directly. Use the Laravel HTTP client (no 2C2P SDK). Read merchant ID, secret, base URL and currency from `config/services.php` (`TWOC2P_*` env), never hard-coded. Tests fake 2C2P with `Http::fake()`. The store currency is THB (`TWOC2P_CURRENCY=THB`). Unpaid orders expire after 30 minutes (`PAYMENT_EXPIRES_MINUTES=30`, read from config); a payment arriving after expiry must not revive the order and needs manual review.

## 2C2P: trust the webhook plus inquiry, never the browser

Only the backend notification (webhook) can mark an order paid. Verify the JWT signature (HMAC-SHA256 with the merchant secret), then confirm with the Payment Inquiry API, and check that the invoice number and amount match the order. The frontend return URL only shows status. Handle the webhook idempotently, because 2C2P may send it more than once. Exclude only the webhook route from CSRF.

## 2C2P: payment data hygiene

Send `invoiceNo` = the payment's unique `invoice_no`. Convert cents to the decimal amount 2C2P expects in one place only. Never store or log card numbers, CVV or the merchant secret. Store only `tran_ref`, `resp_code`, `channel_code` and a sanitised response.
