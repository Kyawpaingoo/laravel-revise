<?php

namespace App\Actions\Auth;

use App\Actions\Fortify\PasswordValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class CreateAdmin
{
    use PasswordValidationRules;

    /**
     * Create an admin with a verified email address.
     *
     * An email address that is already taken is rejected, so an existing
     * account is never promoted or given a new password.
     *
     * @param  array{name: string, email: string, password: string, password_confirmation: string}  $input
     *
     * @throws ValidationException
     */
    public function handle(#[SensitiveParameter] array $input): User
    {
        $input['email'] = Str::lower($input['email']);

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
        ])->validate();

        $admin = new User;

        $admin->forceFill([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ])->save();

        return $admin;
    }
}
