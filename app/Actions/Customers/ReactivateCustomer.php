<?php

namespace App\Actions\Customers;

use App\Models\User;
use Illuminate\Support\Facades\Log;

class ReactivateCustomer
{
    /**
     * Let a deactivated customer log in again.
     */
    public function handle(User $customer, User $admin): void
    {
        $customer->restore();

        Log::info('Customer reactivated.', ['user_id' => $customer->id, 'admin_id' => $admin->id]);
    }
}
