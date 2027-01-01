<?php

namespace App\Actions\Customers;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use App\Support\ListSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ListCustomers
{
    public const array SORTABLE = ['name', 'status', 'sales_count', 'spent_cents', 'registered_at'];

    /**
     * List customers, newest first unless a sort is given, with their
     * number of sales and lifetime spend.
     *
     * @param  string  $search  Any part of the name or email address.
     * @param  bool|null  $isActive  Only active or deactivated customers, or null for both.
     * @return LengthAwarePaginator<int, User>
     */
    public function handle(string $search = '', ?bool $isActive = null, ?ListSort $sort = null): LengthAwarePaginator
    {
        return $this->query($search, $isActive, $sort)->paginate(10);
    }

    /**
     * Get the query for the same customers on all pages.
     *
     * @param  string  $search  Any part of the name or email address.
     * @param  bool|null  $isActive  Only active or deactivated customers, or null for both.
     * @return Builder<User>
     */
    public function query(string $search = '', ?bool $isActive = null, ?ListSort $sort = null): Builder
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
            ->when($sort, fn (Builder $query, ListSort $sort) => $this->sort($query, $sort))
            ->latest()
            ->latest('id');
    }

    /**
     * @param  Builder<User>  $query
     */
    protected function sort(Builder $query, ListSort $sort): void
    {
        match ($sort->column) {
            'status' => $query->orderByRaw("case when deleted_at is null then 0 else 1 end {$sort->direction}"),
            'spent_cents' => $query->orderBy(Order::query()
                ->sales()
                ->selectRaw('coalesce(sum(total_cents), 0)')
                ->whereColumn('orders.user_id', 'users.id'), $sort->direction),
            'registered_at' => $query->orderBy('created_at', $sort->direction),
            'name' => $query->orderByRaw("lower(name) {$sort->direction}"),
            default => $query->orderBy($sort->column, $sort->direction),
        };
    }
}
