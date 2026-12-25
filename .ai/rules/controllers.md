---
paths:
    - 'app/Http/Controllers/**'
---

# Controllers

## Inertia is the primary surface; API is secondary

Storefront (`Shop/`) and admin (`Admin/`) controllers return Inertia responses with session auth. The Sanctum JSON API in `Api/` (Resources, Scramble docs) is kept but not extended unless asked. Keep controllers thin: delegate domain logic to `app/Actions`.
