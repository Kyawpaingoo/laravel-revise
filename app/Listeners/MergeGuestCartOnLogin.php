<?php

namespace App\Listeners;

use App\Actions\Cart\MergeGuestCart;
use App\Models\User;
use Illuminate\Auth\Events\Login;

class MergeGuestCartOnLogin
{
    public function __construct(protected MergeGuestCart $mergeGuestCart) {}

    public function handle(Login $event): void
    {
        if ($event->user instanceof User) {
            $this->mergeGuestCart->handle($event->user);
        }
    }
}
