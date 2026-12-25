---
paths:
    - 'app/Http/Controllers/Auth/**'
---

# Auth

## Google OAuth account linking

Email/password auth is Laravel Fortify (customize via `app/Actions/Fortify`, Inertia pages set in `FortifyServiceProvider`; don't hand-roll auth controllers). Google login uses Laravel Socialite via `App\Actions\Auth\AuthenticateGoogleUser`: require Google's `email_verified`, match by `google_id` then email, otherwise create a verified customer. Keep the password of a verified local account; clear it only when the matched local account never verified its email. Reject deactivated (soft-deleted) users; log failures without tokens. Never make `role` mass-assignable.
