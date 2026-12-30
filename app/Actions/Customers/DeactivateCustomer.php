<?php

namespace App\Actions\Customers;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DeactivateCustomer
{
    /**
     * Lock the customer out of the store and revoke their API tokens.
     *
     * Open sessions end with their next request, because a soft-deleted user
     * can no longer be authenticated. Orders are kept.
     */
    public function handle(User $customer, User $admin): void
    {
        DB::transaction(function () use ($customer): void {
            $customer->tokens()->delete();
            $customer->delete();
        });

        Log::info('Customer deactivated.', ['user_id' => $customer->id, 'admin_id' => $admin->id]);
    }
}
