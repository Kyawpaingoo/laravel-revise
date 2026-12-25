---
paths:
    - 'app/Models/**'
---

# Models

## Money as integer cents; SKU owns price and stock

Store all money as integer minor units in `*_cents` columns, never floats/decimals; format only at the presentation layer. Price, compare-at price and stock live on `Sku`, not `Product`. Define casts in the `casts()` method.

## Order items snapshot purchase data

OrderItem stores a snapshot of product name, SKU code, option labels and unit price at purchase time, and orders snapshot the shipping address. Never recompute placed-order totals from the live catalog.
