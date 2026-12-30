<?php

use App\Actions\Auth\CreateAdmin;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;
use Illuminate\Validation\ValidationException;

function createAdmin(string $email, string $password = 'secret-password', ?string $confirmation = null): PendingCommand
{
    return test()->artisan('admin:create')
        ->expectsQuestion('Name', 'Shop Owner')
        ->expectsQuestion('Email', $email)
        ->expectsQuestion('Password', $password)
        ->expectsQuestion('Confirm password', $confirmation ?? $password);
}

it('creates an admin who can log in and open the admin panel', function () {
    createAdmin('Owner@Example.com')->assertSuccessful();

    $admin = User::sole();

    expect($admin->email)->toBe('owner@example.com')
        ->and($admin->isAdmin())->toBeTrue()
        ->and($admin->hasVerifiedEmail())->toBeTrue();

    $this->post(route('login.store'), ['email' => 'owner@example.com', 'password' => 'secret-password']);

    $this->assertAuthenticatedAs($admin);
    $this->get('/admin')->assertOk();
});

it('leaves an existing account alone', function (bool $deactivated) {
    $user = User::factory()->create(['email' => 'taken@example.com', 'password' => 'old-password']);

    if ($deactivated) {
        $user->delete();
    }

    createAdmin('Taken@example.com')->assertFailed();

    $user = User::withTrashed()->sole();

    expect($user->isAdmin())->toBeFalse()
        ->and($user->trashed())->toBe($deactivated)
        ->and(Hash::check('old-password', $user->password))->toBeTrue();
})->with(['active' => false, 'deactivated' => true]);

it('rejects invalid input', function (string $email, string $password, string $confirmation) {
    createAdmin($email, $password, $confirmation)->assertFailed();

    expect(User::count())->toBe(0);
})->with([
    'malformed email' => ['not-an-email', 'secret-password', 'secret-password'],
    'short password' => ['owner@example.com', 'short', 'short'],
    'different confirmation' => ['owner@example.com', 'secret-password', 'other-password'],
]);

it('requires a strong password in production', function () {
    app()->detectEnvironment(fn (): string => 'production');

    expect(fn () => app(CreateAdmin::class)->handle([
        'name' => 'Shop Owner',
        'email' => 'owner@example.com',
        'password' => 'weakpassword',
        'password_confirmation' => 'weakpassword',
    ]))->toThrow(ValidationException::class);

    expect(User::count())->toBe(0);
});
