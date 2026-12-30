<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view any users.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the given user.
     */
    public function view(User $user, User $model): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create users.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the given user.
     */
    public function update(User $user, User $model): bool
    {
        return $user->is($model);
    }

    /**
     * Determine whether the user can delete the given user.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->is($model);
    }

    /**
     * Determine whether the user can view the store's customers.
     */
    public function viewCustomers(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view, deactivate and reactivate the
     * customer. Admins are not customers, so nobody can lock them out.
     */
    public function manageCustomer(User $user, User $model): bool
    {
        return $user->isAdmin() && ! $model->isAdmin();
    }
}
