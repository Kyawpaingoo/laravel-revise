<?php

namespace App\Listeners;

use App\Models\User;
use App\Notifications\Welcome;
use Illuminate\Auth\Events\Verified;

/**
 * Welcomes customers once their email address is known to be theirs.
 */
class SendWelcome
{
    public function handle(Verified $event): void
    {
        if ($event->user instanceof User && ! $event->user->isAdmin()) {
            $event->user->notify(new Welcome);
        }
    }
}
