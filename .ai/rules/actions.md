---
paths:
    - 'app/Actions/**'
---

# Actions

## Checkout and stock changes are transactional with row locks

Domain logic lives in single-purpose action classes (e.g. PlaceOrder, MergeGuestCart, AdjustStock) with a `handle()` method. Any stock change runs in `DB::transaction` and locks SKU rows with `lockForUpdate()` before checking and decrementing stock, to prevent overselling. Dispatch domain events (OrderPlaced, OrderPaid) after commit. Placing an order reserves stock immediately; a failed or expired 2C2P payment must release it (restock in a locked transaction), and expiring unpaid orders is a scheduled action.
