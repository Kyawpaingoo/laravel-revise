---
paths:
  - 'app/Http/Controllers/Auth/**'
---

# Auth

## Google OAuth account linking
Google login uses Laravel Socialite. Find the user by `google_id`, then by verified email to link an existing account; otherwise create a customer. Never overwrite an existing password; mark email verified; reject deactivated (soft-deleted) users; log failures without tokens.
