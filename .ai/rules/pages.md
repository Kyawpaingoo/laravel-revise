---
paths:
    - 'resources/js/pages/**'
---

# Pages

## Page structure, layouts and Wayfinder

Storefront pages go in `pages/shop/*`, admin pages in `pages/admin/*`, auth pages in `pages/auth/*`, each using its matching layout (ShopLayout, AdminLayout, AuthLayout). Build URLs and form actions with Wayfinder imports (`@/actions`, `@/routes`), never hard-coded paths. Use Inertia `<Form>`/`useForm`; deferred props need skeleton states. Format money from cents in one shared helper.
