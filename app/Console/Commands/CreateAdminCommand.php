<?php

namespace App\Console\Commands;

use App\Actions\Auth\CreateAdmin;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use Laravel\Prompts\Exceptions\NonInteractiveValidationException;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('admin:create')]
#[Description('Create an admin account, asking for its name, email and password')]
class CreateAdminCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(CreateAdmin $createAdmin): int
    {
        try {
            $createAdmin->handle([
                'name' => text(__('Name'), required: true),
                'email' => text(__('Email'), required: true),
                'password' => password(__('Password'), required: true),
                'password_confirmation' => password(__('Confirm password'), required: true),
            ]);
        } catch (NonInteractiveValidationException) {
            $this->components->error(__('Run this command in an interactive terminal, so it can ask for the details.'));

            return self::FAILURE;
        } catch (ValidationException $exception) {
            foreach ($exception->validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $this->components->info(__('Admin created. They can now log in.'));

        return self::SUCCESS;
    }
}
