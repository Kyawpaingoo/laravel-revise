---
paths:
    - 'app/**'
---

# App

## Redis caching for catalog and reports

Cache catalog reads (category tree, product listings, product detail) and sales-report aggregates with `Cache::remember` and namespaced keys (e.g. `catalog:categories:tree`). Invalidate in model observers/event listeners when data changes. Never cache per-user cart, checkout or auth data.

## Structured logging of business events without PII

Log key business events (order placed/failed, payment status, stock adjustments, Google OAuth failures) to the `orders` channel or the default stack with a context array (order id, sku id, user id). Never log passwords, tokens, OAuth secrets, full addresses or emails.
