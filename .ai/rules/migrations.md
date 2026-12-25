---
paths:
    - 'database/migrations/**'
---

# Migrations

## PostgreSQL-compatible migrations with constraints

Production DB is PostgreSQL: avoid MySQL-only features (unsigned tricks, `after()`, enum column changes). Use `foreignId()->constrained()` with explicit `cascadeOnDelete`/`nullOnDelete`; index FKs, `slug`, `sku.code`, `orders.number`, `orders.status`/`placed_at`. Products and users use soft deletes.
