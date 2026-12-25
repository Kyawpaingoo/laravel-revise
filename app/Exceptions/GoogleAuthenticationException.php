<?php

namespace App\Exceptions;

use RuntimeException;

class GoogleAuthenticationException extends RuntimeException
{
    /**
     * Google did not confirm that the account's email address is verified.
     */
    public static function unverifiedEmail(): self
    {
        return new self(__('Your Google account email address is not verified.'));
    }

    /**
     * The matching local account has been deactivated.
     */
    public static function deactivatedAccount(): self
    {
        return new self(__('This account has been deactivated. Please contact support.'));
    }
}
