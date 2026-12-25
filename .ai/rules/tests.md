---
paths:
    - 'tests/**'
---

# Tests

## E-commerce test coverage expectations

Write Pest feature tests per controller/action. Cover authorization for guest, customer and admin; validation failures; stock and overselling (insufficient stock rejects checkout); order total and price-snapshot correctness; cart merge on login. Use factories and their states; fake Mail/Notification/Event/Socialite where needed.
