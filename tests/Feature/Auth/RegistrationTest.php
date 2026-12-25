<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the registration page', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/register'));
});

it('registers a customer and emails a verification link', function () {
    Notification::fake();

    $this->post(route('register.store'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])->assertRedirect(route('home'));

    $user = User::sole();

    $this->assertAuthenticatedAs($user);
    expect($user->role)->toBe(UserRole::Customer)
        ->and($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);
});

it('ignores a role sent with the registration form', function () {
    $this->post(route('register.store'), [
        'name' => 'Mallory',
        'email' => 'mallory@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
        'role' => 'admin',
    ]);

    expect(User::sole()->isAdmin())->toBeFalse();
});

it('rejects an email address that is already registered', function () {
    User::factory()->create(['email' => 'jane@example.com']);

    $this->post(route('register.store'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])->assertSessionHasErrors(['email' => 'The email has already been taken.']);

    $this->assertGuest();
});
