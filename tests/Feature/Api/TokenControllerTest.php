<?php

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

describe('store', function () {
    it('issues a token that authenticates later requests', function () {
        $user = User::factory()->create(['email' => 'jane@example.com']);

        $response = $this->postJson(route('tokens.store'), [
            'email' => 'jane@example.com',
            'password' => 'password',
            'device_name' => 'Jane phone',
        ]);

        $response->assertCreated()->assertJsonStructure(['token']);

        expect($user->tokens()->sole()->name)->toBe('Jane phone');

        $this->withToken($response->json('token'))
            ->getJson(route('users.show', $user))
            ->assertOk();
    });

    it('returns 422 when the password is wrong', function () {
        User::factory()->create(['email' => 'jane@example.com']);

        $this->postJson(route('tokens.store'), [
            'email' => 'jane@example.com',
            'password' => 'wrong-password',
            'device_name' => 'Jane phone',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'The provided credentials are incorrect.']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    });

    it('returns 422 for a soft deleted user', function () {
        User::factory()->create(['email' => 'jane@example.com'])->delete();

        $this->postJson(route('tokens.store'), [
            'email' => 'jane@example.com',
            'password' => 'password',
            'device_name' => 'Jane phone',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'The provided credentials are incorrect.']);
    });

    it('returns 422 when required fields are missing', function () {
        $this->postJson(route('tokens.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'email' => 'The email field is required.',
                'password' => 'The password field is required.',
                'device_name' => 'The device name field is required.',
            ]);
    });

    it('returns 429 after too many attempts', function () {
        foreach (range(1, 6) as $attempt) {
            $this->postJson(route('tokens.store'), [])->assertUnprocessable();
        }

        $this->postJson(route('tokens.store'), [])->assertTooManyRequests();
    });
});

describe('destroy', function () {
    it('revokes only the token used for the request', function () {
        $user = User::factory()->create();
        $currentToken = $user->createToken('current')->plainTextToken;
        $user->createToken('other');

        $this->withToken($currentToken)
            ->deleteJson(route('tokens.destroy'))
            ->assertNoContent();

        expect(PersonalAccessToken::pluck('name')->all())->toBe(['other']);
    });

    it('returns 401 when no token is provided', function () {
        $this->deleteJson(route('tokens.destroy'))->assertUnauthorized();
    });
});
