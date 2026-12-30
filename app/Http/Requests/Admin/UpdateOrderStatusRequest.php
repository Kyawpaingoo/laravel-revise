<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateOrderStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $order = $this->route('order');

        return $order instanceof Order && ($this->user()?->can('manage', $order) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Whether the order can move to the status is checked when it is locked.
     *
     * @return array<string, list<Enum|string>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(OrderStatus::class)],
        ];
    }

    /**
     * Get the status to move the order to.
     */
    public function status(): OrderStatus
    {
        return OrderStatus::from($this->validated('status'));
    }
}
