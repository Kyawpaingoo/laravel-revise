<?php

use App\Models\User;
use App\Notifications\Welcome;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;

/**
 * Build the user Socialite returns for a Google account.
 *
 * @param  array<string, mixed>  $overrides
 */
function fakeGoogleUser(array $overrides = []): SocialiteUser
{
    $raw = array_merge([
        'sub' => '109876543210',
        'email' => 'jane@example.com',
        'email_verified' => true,
        'name' => 'Jane Doe',
        'picture' => 'https://lh3.googleusercontent.com/a/jane',
    ], $overrides);

    return (new SocialiteUser)->setRaw($raw)->map([
        'id' => $raw['sub'],
        'name' => $raw['name'],
        'email' => $raw['email'],
        'avatar' => $raw['picture'],
    ]);
}

it('redirects to the Google consent screen', function () {
    Socialite::fake('google');

    $this->get(route('auth.google.redirect'))
        ->assertRedirect('https://socialite.fake/google/authorize');
});

it('creates a verified customer for a new Google account and logs them in', function () {
    Socialite::fake('google', fakeGoogleUser());

    $this->get(route('auth.google.callback'))->assertRedirect(route('home'));

    $user = User::sole();

    $this->assertAuthenticatedAs($user);
    expect($user)
        ->email->toBe('jane@example.com')
        ->name->toBe('Jane Doe')
        ->google_id->toBe('109876543210')
        ->avatar_url->toBe('https://lh3.googleusercontent.com/a/jane')
        ->password->toBeNull()
        ->isAdmin()->toBeFalse()
        ->hasVerifiedEmail()->toBeTrue();
});

it('logs in the user already linked to the Google account', function () {
    $user = User::factory()->google()->create(['google_id' => '109876543210', 'email' => 'old@example.com']);
    Socialite::fake('google', fakeGoogleUser(['picture' => 'https://lh3.googleusercontent.com/a/new']));

    $this->get(route('auth.google.callback'))->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user);
    expect(User::count())->toBe(1)
        ->and($user->fresh()->avatar_url)->toBe('https://lh3.googleusercontent.com/a/new');
});

it('links a verified account with the same email and keeps its password', function () {
    $user = User::factory()->create(['email' => 'jane@example.com', 'password' => 'secret-password']);
    Socialite::fake('google', fakeGoogleUser());

    $this->get(route('auth.google.callback'))->assertRedirect(route('home'));

    $user->refresh();

    $this->assertAuthenticatedAs($user);
    expect($user->google_id)->toBe('109876543210')
        ->and(Hash::check('secret-password', $user->password))->toBeTrue();
});

it('clears the password of an unverified account with the same email before linking it', function () {
    $user = User::factory()->unverified()->create(['email' => 'jane@example.com', 'password' => 'set-by-someone-else']);
    Socialite::fake('google', fakeGoogleUser());

    $this->get(route('auth.google.callback'));

    $user->refresh();

    $this->assertAuthenticatedAs($user);
    expect($user->password)->toBeNull()
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->google_id)->toBe('109876543210');
});

it('welcomes customers whose email address Google verified, but only once', function (bool $isRegistered) {
    Notification::fake();
    Socialite::fake('google', fakeGoogleUser());

    if ($isRegistered) {
        User::factory()->unverified()->create(['email' => 'jane@example.com']);
    }

    $this->get(route('auth.google.callback'));
    $this->post(route('logout'));
    $this->get(route('auth.google.callback'));

    Notification::assertSentToTimes(User::sole(), Welcome::class, 1);
})->with(['new' => false, 'registered but unverified' => true]);

it('sends admins to the admin dashboard', function () {
    User::factory()->admin()->create(['email' => 'jane@example.com']);
    Socialite::fake('google', fakeGoogleUser());

    $this->get(route('auth.google.callback'))->assertRedirect(route('admin.dashboard'));
});

it('rejects a Google account whose email is not verified', function () {
    Socialite::fake('google', fakeGoogleUser(['email_verified' => false]));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', 'Your Google account email address is not verified.');

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

it('rejects a deactivated account', function () {
    User::factory()->create(['email' => 'jane@example.com'])->delete();
    Socialite::fake('google', fakeGoogleUser());

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', 'This account has been deactivated. Please contact support.');

    $this->assertGuest();
});

it('returns to the login page when the user cancels on Google', function () {
    Socialite::fake('google', fakeGoogleUser());

    $this->get(route('auth.google.callback', ['error' => 'access_denied']))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', 'Google sign-in was cancelled.');

    $this->assertGuest();
});

it('returns to the login page when the OAuth state is invalid', function () {
    Socialite::fake('google', fn () => throw new InvalidStateException);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', 'Google sign-in failed. Please try again.');

    $this->assertGuest();
});
