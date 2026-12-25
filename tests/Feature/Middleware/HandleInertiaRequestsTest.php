<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('shares only safe user fields', function () {
    $user = User::factory()->google()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar_url' => $user->avatar_url,
                'role' => 'customer',
                'email_verified_at' => $user->email_verified_at->toIso8601String(),
            ]));
});

it('shares whether the user may access the admin panel', function (Closure $makeUser, bool $canAccessAdmin) {
    $this->actingAs($makeUser())
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.can.accessAdmin', $canAccessAdmin));
})->with([
    'admin' => [fn () => User::factory()->admin()->create(), true],
    'customer' => [fn () => User::factory()->create(), false],
]);

it('shares no user for guests', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('shop/home')
            ->where('auth.user', null)
            ->where('auth.can.accessAdmin', false));
});
