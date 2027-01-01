<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Support\ListSort;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\LengthAwarePaginator;

class ListOrders
{
    public const array SORTABLE = ['number', 'placed_at', 'customer_name', 'status', 'units_count', 'total_cents', 'created_at'];

    /**
     * List orders for the admin, newest first unless a sort is given, with
     * their customers.
     *
     * @param  string  $number  Any part of the order number.
     * @param  CarbonImmutable|null  $from  The first day, in the store's time zone.
     * @param  CarbonImmutable|null  $to  The last day, in the store's time zone.
     * @param  User|null  $customer  Only orders of this customer, or null for all.
     * @return LengthAwarePaginator<int, Order>
     */
    public function handle(string $number = '', ?OrderStatus $status = null, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null, ?User $customer = null, ?ListSort $sort = null): LengthAwarePaginator
    {
        return $this->query($number, $status, $from, $to, $customer, $sort)->paginate(10);
    }

    /**
     * Get the query for the same orders on all pages.
     *
     * @param  string  $number  Any part of the order number.
     * @param  CarbonImmutable|null  $from  The first day, in the store's time zone.
     * @param  CarbonImmutable|null  $to  The last day, in the store's time zone.
     * @param  User|null  $customer  Only orders of this customer, or null for all.
     * @return Builder<Order>
     */
    public function query(string $number = '', ?OrderStatus $status = null, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null, ?User $customer = null, ?ListSort $sort = null): Builder
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $number).'%';

        return Order::query()
            ->when($number !== '', fn (Builder $query) => $query->whereRaw("lower(number) like lower(?) escape '!'", [$pattern]))
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->when($from !== null, fn (Builder $query) => $query->where('placed_at', '>=', $from?->utc()))
            ->when($to !== null, fn (Builder $query) => $query->where('placed_at', '<', $to?->addDay()->utc()))
            ->when($customer !== null, fn (Builder $query) => $query->where('user_id', $customer?->id))
            ->with(['user' => fn (Relation $user) => $user->withTrashed()])
            ->withSum('items', 'quantity')
            ->when($sort, fn (Builder $query, ListSort $sort) => $this->sort($query, $sort))
            ->latest('placed_at')
            ->latest('id');
    }

    /**
     * @param  Builder<Order>  $query
     */
    protected function sort(Builder $query, ListSort $sort): void
    {
        match ($sort->column) {
            'customer_name' => $query->orderBy(User::query()
                ->withTrashed()
                ->selectRaw('lower(name)')
                ->whereColumn('users.id', 'orders.user_id'), $sort->direction),
            'units_count' => $query->orderBy('items_sum_quantity', $sort->direction),
            default => $query->orderBy($sort->column, $sort->direction),
        };
    }
}
