<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ReadsFilters;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class IndexCustomerRequest extends FormRequest
{
    use ReadsFilters;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('viewCustomers', User::class) ?? false;
    }

    /**
     * Get the account status to filter by.
     *
     * @return 'active'|'deactivated'|null
     */
    public function status(): ?string
    {
        return match ($this->filter('status')) {
            'active' => 'active',
            'deactivated' => 'deactivated',
            default => null,
        };
    }
}
