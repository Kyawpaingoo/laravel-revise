# Mini E-commerce — Project Brief

## 1. Overview

A small, production-grade e-commerce application. Customers sign in, browse a product catalog, add product variants to a cart and check out. Admins manage the catalog (products, categories, variants and SKUs), follow orders, review sales and manage customers.

| Surface    | URL prefix | Users                    | Auth                                  |
| ---------- | ---------- | ------------------------ | ------------------------------------- |
| Storefront | `/`        | Customers                | Session: email/password, Google OAuth |
| Admin      | `/admin`   | Admins                   | Session + `access-admin` gate         |
| JSON API   | `/api`     | Integrations (secondary) | Sanctum tokens                        |

Both web surfaces are Inertia + React pages served by Laravel. The existing Sanctum JSON API (users, tokens, Scramble docs at `/docs/api`) stays as a secondary surface and is not extended unless asked.

## 2. Goals

### Product goals

- A customer can go from landing page to a placed order in a few clicks: browse → product → choose variant → cart → checkout → confirmation.
- A customer can sign in with Google or email/password and see their order history.
- An admin can fully manage the catalog, including variant options (e.g. size, color) and per-SKU price and stock.
- An admin can see sales performance (revenue, orders, top products) for a date range and export it.
- An admin can find a customer, see their orders and deactivate them.

### Engineering goals

- **Correct**: no overselling (stock is reserved in a locked transaction); order prices are snapshotted at purchase time; money is stored as integers.
- **Tested**: Pest feature tests for every controller and action, including authorization and failure cases.
- **Typed**: strict PHP types + PHPStan; TypeScript with Wayfinder-generated route helpers.
- **Fast**: catalog reads and report aggregates are cached in Redis with explicit invalidation.
- **Observable**: key business events are logged with structured context.
- **Deployable**: runs on Laravel Cloud with PostgreSQL, Redis, queue workers and a real mailer.

### Non-goals (v1)

- Live payment processing: v1 uses the **2C2P sandbox** only (no real money), behind a `PaymentGateway` interface; going live means switching credentials and the base URL.
- Refunds and partial captures through the gateway (admins cancel orders manually in v1).
- Multi-vendor, multi-currency (the store sells in **THB** only), multi-language.
- Shipping-carrier integrations, tax engines, coupons/discounts.
- Product reviews, wishlists, recommendations.

## 3. Scope & Features

### Storefront (customer)

- **Auth**: register/login with email + password; "Continue with Google" (OAuth); logout; password reset; email verification.
- **Browse**: product listing with category filter, keyword search, sorting (newest, price), pagination.
- **Product detail**: images, description, variant selectors (e.g. Size × Color) that resolve to one SKU, showing its price and stock.
- **Cart**: add/update/remove items; guest cart kept in the session and merged into the user's DB cart on login; stock checked when adding and again at checkout.
- **Checkout**: shipping address (saved addresses reusable), order summary, place order → redirect to the 2C2P hosted payment page (sandbox) → return to an order status page that shows paid / failed / pending. Unpaid orders expire after **30 minutes** and their stock is released.
- **After purchase**: confirmation page, confirmation email once payment is confirmed, order history and order detail pages.

### Admin panel

- **Dashboard**: today's / this month's revenue, orders count, low-stock SKUs, latest orders.
- **Categories**: CRUD, nested one level or more via `parent_id`, slug, active flag.
- **Products**: CRUD, slug, description, category, images, active/draft status, soft delete.
- **Variants & SKUs**: define options (Size, Color) and their values per product; generate or edit SKUs for value combinations; per-SKU code, price, compare-at price, stock quantity, active flag.
- **Orders**: list/filter by status and date; detail view; status flow (pending_payment → paid → processing → shipped → delivered; or cancelled / expired), payment status and 2C2P reference shown on the order, that notify the customer by email.
- **Sales report**: revenue and orders by day for a date range, average order value, top products/SKUs, CSV export.
- **Customers**: list/search, view profile + order history + lifetime spend, deactivate/reactivate (soft delete).

## 4. Domain Model (draft)

| Table                   | Key columns / notes                                                                                                                                                                                                                             |
| ----------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `users`                 | existing + `role` (customer/admin), `google_id` (nullable, unique), `avatar_url`; soft deletes                                                                                                                                                  |
| `addresses`             | `user_id`, name, phone, line1, line2, city, state, postal_code, country, `is_default`                                                                                                                                                           |
| `categories`            | `parent_id` (nullable), name, `slug` (unique), `is_active`, position                                                                                                                                                                            |
| `products`              | `category_id`, name, `slug` (unique), description, `status` (draft/active), soft deletes                                                                                                                                                        |
| `product_images`        | `product_id`, path, position                                                                                                                                                                                                                    |
| `product_options`       | `product_id`, name (e.g. Size), position                                                                                                                                                                                                        |
| `product_option_values` | `product_option_id`, value (e.g. M), position                                                                                                                                                                                                   |
| `skus`                  | `product_id`, `code` (unique), `price_cents`, `compare_at_price_cents`, `stock`, `is_active`                                                                                                                                                    |
| `sku_option_value`      | pivot `sku_id` ↔ `product_option_value_id`                                                                                                                                                                                                      |
| `carts` / `cart_items`  | cart per user; items reference `sku_id`, `quantity`                                                                                                                                                                                             |
| `orders`                | `user_id`, `number` (unique), `status` (pending_payment/paid/processing/shipped/delivered/cancelled/expired), `subtotal_cents`, `shipping_cents`, `total_cents`, shipping address snapshot (json), `placed_at`                                  |
| `order_items`           | `order_id`, `sku_id` (nullable on delete), snapshot of product name, SKU code, option labels, `unit_price_cents`, `quantity`, `line_total_cents`                                                                                                |
| `payments`              | `order_id`, `gateway` (`2c2p`), `status` (pending/paid/failed/expired), `amount_cents`, `currency`, `invoice_no` (unique, sent to 2C2P), `payment_token`, `tran_ref`, `resp_code`, `channel_code`, `paid_at`, raw response (json, no card data) |

Rules: money is always **integer minor units** (`*_cents`, i.e. THB satang: ฿1.00 = 100); price and stock live on the **SKU**, not the product; order items never read live catalog prices once placed.

## 5. Architecture & Tech Stack

| Concern                 | Choice                                                                                                                                                                                                                                                               |
| ----------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Backend                 | Laravel 13, PHP 8.6                                                                                                                                                                                                                                                  |
| Frontend                | Inertia v3 + React 19 + TypeScript, Vite                                                                                                                                                                                                                             |
| Styling / UI            | Tailwind CSS v4; **custom UI component kit modeled on shadcn/ui** in `resources/js/components/ui` (Button, Input, Select, Dialog, Table, Card, Badge, Toast, …) built with `cn()` from `resources/js/lib/utils.ts` and CSS-variable theme tokens                     |
| Routing in JS           | Laravel Wayfinder (`@/actions`, `@/routes`)                                                                                                                                                                                                                          |
| Auth                    | Session auth for web via Laravel Fortify (`laravel/fortify`, approved: login, registration, password reset, email verification); Google OAuth via Laravel Socialite (`laravel/socialite`, approved); Sanctum for the API                                             |
| Charts                  | Highcharts (approved) for the admin dashboard and sales report, wrapped in shared React chart components themed from the UI kit tokens                                                                                                                               |
| Payments                | 2C2P Payment Gateway (sandbox) via its hosted payment page: Payment Token API → redirect → backend notification (webhook) → Payment Inquiry to confirm. Called with the Laravel HTTP client; JWT payloads signed/verified with HMAC-SHA256 using the merchant secret |
| Email                   | Laravel Notifications / Mailables, queued; order placed, order status changed, welcome, password reset                                                                                                                                                               |
| Cache / queue / session | Redis in production (database driver locally)                                                                                                                                                                                                                        |
| Logging                 | Laravel logging; dedicated `orders` channel for checkout/payment/stock events; Laravel Cloud log stream in production                                                                                                                                                |
| Database                | PostgreSQL                                                                                                                                                                                                                                                           |
| Hosting                 | Laravel Cloud (app, queue worker, Postgres, Redis/KV, scheduler)                                                                                                                                                                                                     |
| Quality                 | Pest, PHPStan (Larastan), Pint, `vp check`, `tsc`                                                                                                                                                                                                                    |

### Code organisation

```
app/
  Actions/            single-purpose domain actions (PlaceOrder, MergeGuestCart, AdjustStock…)
  Events/ Listeners/  OrderPlaced, OrderStatusChanged …
  Http/Controllers/
    Shop/             storefront controllers (Inertia)
    Admin/            admin controllers (Inertia)
    Auth/             login, register, Google OAuth
    Api/              existing Sanctum JSON API
  Models/ Policies/ Notifications/
  Services/Payments/  PaymentGateway contract + TwoC2PGateway (2C2P sandbox)
  Http/Controllers/Payments/  2C2P frontend return + backend notification (webhook)
resources/js/
  components/ui/      shadcn-style primitives
  components/         composed app components
  components/charts/  Highcharts wrappers (RevenueChart, TopProductsChart…)
  layouts/            ShopLayout, AdminLayout, AuthLayout
  pages/shop/ pages/admin/ pages/auth/
```

### Request flow (checkout with 2C2P)

```
React page ──(Inertia POST, Wayfinder route)──▶ Shop\CheckoutController
   └─▶ FormRequest validation ─▶ PlaceOrder action
          DB::transaction {
            lock SKUs (lockForUpdate) → verify stock → decrement stock
            create order (pending_payment) + item snapshots + payment (pending)
          }
          ─▶ PaymentGateway::createPayment(order)  → 2C2P Payment Token API
   ◀── Inertia::location(webPaymentUrl)   (customer pays on 2C2P sandbox page)

2C2P ──POST backend notification (JWT)──▶ Payments\TwoC2PWebhookController
   └─▶ verify JWT signature ─▶ Payment Inquiry API (confirm) ─▶ HandlePaymentResult action
          idempotent: paid   → order paid → event OrderPaid ─▶ queued confirmation email
                      failed → order cancelled → stock released
          ─▶ cache invalidation (reports, stock) ─▶ log channel "orders"

2C2P ──redirect (frontendReturnUrl)──▶ order status page (shows paid / pending / failed;
                                         never marks an order paid by itself)
Scheduler ─▶ ExpireUnpaidOrders: pending_payment older than 30 minutes (`PAYMENT_EXPIRES_MINUTES=30`), runs every minute → expired, stock released
```

## 6. Environments & Configuration

|                         | Local                                                          | Laravel Cloud                                             |
| ----------------------- | -------------------------------------------------------------- | --------------------------------------------------------- |
| DB                      | PostgreSQL (or sqlite for quick tests)                         | Managed PostgreSQL                                        |
| Cache / queue / session | `database`                                                     | Redis                                                     |
| Payments                | 2C2P sandbox (webhook reached via a tunnel, e.g. Expose/ngrok) | 2C2P sandbox (switch to production credentials at launch) |
| Mail                    | `MAIL_MAILER=log`                                              | real SMTP/API mailer                                      |
| Logs                    | `single` file                                                  | Cloud log stream (`stderr`)                               |

Environment variables to add: `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`, `TWOC2P_MERCHANT_ID`, `TWOC2P_SECRET_KEY`, `TWOC2P_BASE_URL` (sandbox), `TWOC2P_CURRENCY=THB`, `PAYMENT_EXPIRES_MINUTES=30`, `DB_*` (pgsql), `REDIS_*`, `CACHE_STORE`, `QUEUE_CONNECTION`, `SESSION_DRIVER`, `MAIL_*`. Never commit real secrets.

## 7. Milestones

| #   | Milestone          | Outcome                                                                                                             |
| --- | ------------------ | ------------------------------------------------------------------------------------------------------------------- |
| M1  | Foundation         | UI kit primitives, Shop/Admin/Auth layouts, roles, email + Google login, admin gate                                 |
| M2  | Catalog admin      | Categories, products, images, options, SKUs CRUD                                                                    |
| M3  | Storefront browse  | Listing, filters, search, product detail with variant picker                                                        |
| M4  | Cart & checkout    | Guest/user cart + merge, checkout, 2C2P sandbox payment + webhook, unpaid-order expiry, order emails, order history |
| M5  | Admin insights     | Orders management, sales report + CSV, customer management, dashboard                                               |
| M6  | Hardening & deploy | Redis caching, structured logging, queue workers, Laravel Cloud deployment                                          |

## 8. Definition of Done

A change is done when:

- Feature tests cover the new behaviour and its key failure cases, and `php artisan test --compact` passes.
- `vendor/bin/pint --dirty --format agent` and PHPStan are clean.
- `npm run check` and `npm run types:check` are clean; Wayfinder helpers are regenerated.
- The relevant rules in `.ai/rules` are followed.

## 9. Open Questions / Pending Approvals

Decided: `laravel/fortify` (auth backend), `laravel/socialite` (Google OAuth) and Highcharts (charts) are approved dependencies; payments use the 2C2P sandbox (no new Composer package — Laravel HTTP client + HMAC-SHA256 JWT). Currency is THB; unpaid orders expire after 30 minutes.

- Redis client on Laravel Cloud (`phpredis` expected) and whether to switch local dev to Redis.
- Highcharts licence: free for non-commercial use; a commercial licence is needed if this ships as a commercial product.
- 2C2P: which payment channels to enable in the sandbox merchant.
- Production mail provider (Postmark, Resend, SES, …).
