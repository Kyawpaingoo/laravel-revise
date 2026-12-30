<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\LengthAwarePaginator;

class ListOrders
{
    /**
     * List orders for the admin, newest first, with their customers.
     *
     * @param  string  $number  Any part of the order number.
     * @param  CarbonImmutable|null  $from  The first day, in the store's time zone.
     * @param  CarbonImmutable|null  $to  The last day, in the store's time zone.
     * @return LengthAwarePaginator<int, Order>
     */
    public function handle(string $number = '', ?OrderStatus $status = null, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): LengthAwarePaginator
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $number).'%';

        return Order::query()
            ->when($number !== '', fn (Builder $query) => $query->whereRaw("lower(number) like lower(?) escape '!'", [$pattern]))
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->when($from !== null, fn (Builder $query) => $query->where('placed_at', '>=', $from?->utc()))
            ->when($to !== null, fn (Builder $query) => $query->where('placed_at', '<', $to?->addDay()->utc()))
            ->with(['user' => fn (Relation $user) => $user->withTrashed()])
            ->withSum('items', 'quantity')
            ->latest('placed_at')
            ->latest('id')
            ->paginate(20);
    }
}
