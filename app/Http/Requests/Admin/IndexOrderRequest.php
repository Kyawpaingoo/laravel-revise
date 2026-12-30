<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderStatus;
use App\Http\Requests\Concerns\ReadsFilters;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class IndexOrderRequest extends FormRequest
{
    use ReadsFilters;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Order::class) ?? false;
    }

    /**
     * Get the status to filter by.
     */
    public function status(): ?OrderStatus
    {
        return OrderStatus::tryFrom($this->filter('status'));
    }

    /**
     * Get the first day to list orders of.
     */
    public function from(): ?CarbonImmutable
    {
        return $this->day('from');
    }

    /**
     * Get the last day to list orders of.
     */
    public function to(): ?CarbonImmutable
    {
        return $this->day('to');
    }
}
