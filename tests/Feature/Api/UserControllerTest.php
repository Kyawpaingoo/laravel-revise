<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->authenticatedUser = User::factory()->create();

    Sanctum::actingAs($this->authenticatedUser);
});

it('returns 401 when no token is provided', function () {
    $this->app['auth']->forgetGuards();

    $this->getJson(route('users.index'))->assertUnauthorized();
});

describe('index', function () {
    it('returns a paginated list of users', function () {
        User::factory()->count(2)->create();

        $this->getJson(route('users.index'))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'name', 'email', 'email_verified_at', 'created_at', 'updated_at']],
                'links',
                'meta',
            ]);
    });

    it('does not include soft deleted users', function () {
        User::factory()->create()->delete();

        $this->getJson(route('users.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->authenticatedUser->id);
    });

    it('does not expose the password or remember token', function () {
        $this->getJson(route('users.index'))
            ->assertOk()
            ->assertJsonMissingPath('data.0.password')
            ->assertJsonMissingPath('data.0.remember_token');
    });
});

describe('store', function () {
    it('creates a user with a hashed password and returns 201', function () {
        $response = $this->postJson(route('users.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Jane Doe')
            ->assertJsonPath('data.email', 'jane@example.com')
            ->assertJsonMissingPath('data.password');

        $user = User::firstWhere('email', 'jane@example.com');

        expect($user)->not->toBeNull()
            ->and(Hash::check('secret-password', $user->password))->toBeTrue();
    });

    it('returns 422 when required fields are missing', function () {
        $this->postJson(route('users.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name' => 'The name field is required.',
                'email' => 'The email field is required.',
                'password' => 'The password field is required.',
            ]);

        $this->assertDatabaseCount('users', 1);
    });

    it('returns 422 when the email is already taken', function () {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson(route('users.store'), [
            'name' => 'Jane Doe',
            'email' => 'taken@example.com',
            'password' => 'secret-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'The email has already been taken.']);
    });

    it('returns 422 when the email is not valid', function () {
        $this->postJson(route('users.store'), [
            'name' => 'Jane Doe',
            'email' => 'not-an-email',
            'password' => 'secret-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'The email field must be a valid email address.']);
    });

    it('returns 422 when the password is too short', function () {
        $this->postJson(route('users.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'short',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'The password field must be at least 8 characters.']);
    });
});

describe('show', function () {
    it('returns the requested user', function () {
        $user = User::factory()->create();

        $this->getJson(route('users.show', $user))
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email);
    });

    it('returns 404 for a soft deleted user', function () {
        $user = User::factory()->create();
        $user->delete();

        $this->getJson(route('users.show', $user))->assertNotFound();
    });

    it('returns 404 for a user that does not exist', function () {
        $this->getJson(route('users.show', 999))->assertNotFound();
    });
});

describe('update', function () {
    it('updates only the provided fields', function () {
        $user = $this->authenticatedUser;
        $user->update(['name' => 'Old Name', 'email' => 'old@example.com']);

        $this->patchJson(route('users.update', $user), ['name' => 'New Name'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.email', 'old@example.com');

        expect($user->fresh())
            ->name->toBe('New Name')
            ->email->toBe('old@example.com');
    });

    it('updates the password as a hash', function () {
        $user = $this->authenticatedUser;

        $this->patchJson(route('users.update', $user), ['password' => 'new-secret-password'])
            ->assertOk();

        expect(Hash::check('new-secret-password', $user->fresh()->password))->toBeTrue();
    });

    it('allows a user to keep their own email', function () {
        $user = $this->authenticatedUser;
        $user->update(['email' => 'same@example.com']);

        $this->patchJson(route('users.update', $user), ['email' => 'same@example.com'])
            ->assertOk();
    });

    it('returns 422 when the email belongs to another user', function () {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = $this->authenticatedUser;
        $user->update(['email' => 'mine@example.com']);

        $this->patchJson(route('users.update', $user), ['email' => 'taken@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'The email has already been taken.']);

        expect($user->fresh()->email)->toBe('mine@example.com');
    });

    it('returns 422 when a provided field is empty', function () {
        $user = $this->authenticatedUser;

        $this->patchJson(route('users.update', $user), ['name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'The name field is required.']);
    });

    it('returns 403 when updating another user', function () {
        $otherUser = User::factory()->create(['name' => 'Original']);

        $this->patchJson(route('users.update', $otherUser), ['name' => 'Hijacked'])
            ->assertForbidden();

        expect($otherUser->fresh()->name)->toBe('Original');
    });
});

describe('destroy', function () {
    it('soft deletes the user, revokes their tokens, and returns 204', function () {
        $user = $this->authenticatedUser;
        $user->createToken('phone');

        $this->deleteJson(route('users.destroy', $user))->assertNoContent();

        $this->assertSoftDeleted($user);
        expect($user->tokens()->count())->toBe(0);
    });

    it('returns 403 when deleting another user', function () {
        $otherUser = User::factory()->create();

        $this->deleteJson(route('users.destroy', $otherUser))->assertForbidden();

        $this->assertNotSoftDeleted($otherUser);
    });

    it('returns 404 for a user that does not exist', function () {
        $this->deleteJson(route('users.destroy', 999))->assertNotFound();
    });
});
