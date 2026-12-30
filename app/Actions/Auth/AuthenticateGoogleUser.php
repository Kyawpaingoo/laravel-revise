<?php

namespace App\Actions\Auth;

use App\Exceptions\GoogleAuthenticationException;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\AbstractUser;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class AuthenticateGoogleUser
{
    /**
     * Find, link or create the local user for a Google account.
     *
     * Users are matched by Google ID first, then by email address. Linking to an
     * existing account keeps its password, unless the account never verified its
     * email: ownership of that address was never proven, so its password is
     * cleared and Google becomes the proof of ownership.
     *
     * @throws GoogleAuthenticationException
     */
    public function handle(SocialiteUser $googleUser): User
    {
        $email = Str::lower((string) $googleUser->getEmail());

        if ($email === '' || ! $this->hasVerifiedEmail($googleUser)) {
            throw GoogleAuthenticationException::unverifiedEmail();
        }

        return DB::transaction(function () use ($googleUser, $email): User {
            $user = User::withTrashed()->where('google_id', $googleUser->getId())->first()
                ?? User::withTrashed()->where('email', $email)->first();

            if ($user?->trashed()) {
                throw GoogleAuthenticationException::deactivatedAccount();
            }

            if ($user === null) {
                return $this->createUser($googleUser, $email);
            }

            return $this->linkUser($user, $googleUser);
        });
    }

    /**
     * Determine whether Google reports the email address as verified.
     */
    protected function hasVerifiedEmail(SocialiteUser $googleUser): bool
    {
        $raw = $googleUser instanceof AbstractUser ? $googleUser->getRaw() : [];

        return filter_var($raw['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Create a new customer from the Google account.
     */
    protected function createUser(SocialiteUser $googleUser, string $email): User
    {
        $user = new User;

        $user->forceFill([
            'name' => $googleUser->getName() ?: Str::before($email, '@'),
            'email' => $email,
            'google_id' => $googleUser->getId(),
            'avatar_url' => $googleUser->getAvatar(),
            'email_verified_at' => now(),
            'password' => null,
        ])->save();

        DB::afterCommit(fn () => event(new Verified($user)));

        return $user;
    }

    /**
     * Link the Google account to an existing user.
     */
    protected function linkUser(User $user, SocialiteUser $googleUser): User
    {
        $attributes = [
            'google_id' => $googleUser->getId(),
            'avatar_url' => $googleUser->getAvatar() ?? $user->avatar_url,
        ];

        if (! $user->hasVerifiedEmail()) {
            $attributes['email_verified_at'] = now();
            $attributes['password'] = null;

            DB::afterCommit(fn () => event(new Verified($user)));
        }

        $user->forceFill($attributes)->save();

        return $user;
    }
}
