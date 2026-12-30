<?php

namespace App\Actions\Customers;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ListCustomers
{
    /**
     * List customers, newest first, with their number of sales and lifetime spend.
     *
     * @param  string  $search  Any part of the name or email address.
     * @param  bool|null  $isActive  Only active or deactivated customers, or null for both.
     * @return LengthAwarePaginator<int, User>
     */
    public function handle(string $search = '', ?bool $isActive = null): LengthAwarePaginator
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        return User::query()
            ->withTrashed()
            ->where('role', UserRole::Customer)
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereRaw("lower(name) like lower(?) escape '!'", [$pattern])
                ->orWhereRaw("lower(email) like lower(?) escape '!'", [$pattern])))
            ->when($isActive === true, fn (Builder $query) => $query->whereNull('deleted_at'))
            ->when($isActive === false, fn (Builder $query) => $query->whereNotNull('deleted_at'))
            ->withCount(['orders as sales_count' => fn (Builder $orders) => $orders->whereIn('status', OrderStatus::sales())])
            ->withSum(['orders as spent_cents' => fn (Builder $orders) => $orders->whereIn('status', OrderStatus::sales())], 'total_cents')
            ->latest()
            ->latest('id')
            ->paginate(20);
    }
}
