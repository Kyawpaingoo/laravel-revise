---
paths:
    - 'app/Http/Controllers/Admin/**'
---

# Admin

## Admin controllers: prefix, gate, policies, form requests

Admin routes live under the `/admin` prefix with `admin.` route names and `auth` + `can:access-admin` middleware. Authorize each action with a policy, validate with Form Requests, and return `Inertia::render('admin/...')`.
