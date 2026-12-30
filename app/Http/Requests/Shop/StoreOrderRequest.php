<?php

namespace App\Http\Requests\Shop;

use App\Models\Address;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @phpstan-import-type ShippingAddress from Address
 */
class StoreOrderRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * The address fields are ignored when a saved address is chosen.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isNewAddress = Rule::excludeIf(fn (): bool => $this->filled('address_id'));

        return [
            'address_id' => ['nullable', 'integer', Rule::exists('addresses', 'id')->where('user_id', $this->user()?->getAuthIdentifier())],
            'name' => [$isNewAddress, 'required', 'string', 'max:255'],
            'phone' => [$isNewAddress, 'required', 'string', 'max:30', 'regex:/\A\+?[0-9][0-9 ()-]{5,}\z/'],
            'line1' => [$isNewAddress, 'required', 'string', 'max:255'],
            'line2' => [$isNewAddress, 'nullable', 'string', 'max:255'],
            'city' => [$isNewAddress, 'required', 'string', 'max:255'],
            'state' => [$isNewAddress, 'required', 'string', 'max:255'],
            'postal_code' => [$isNewAddress, 'required', 'string', 'max:20'],
            'country' => [$isNewAddress, 'required', 'string', 'max:100'],
            'save_address' => [$isNewAddress, 'boolean'],
            'expected_total_cents' => ['required', 'integer'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'address_id.exists' => __('This address no longer exists. Choose another one.'),
            'phone.regex' => __('Enter a valid phone number.'),
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'line1' => __('address'),
            'line2' => __('address line 2'),
            'city' => __('township or city'),
            'state' => __('state or region'),
        ];
    }

    /**
     * Get the address to ship to, saved or new.
     *
     * @return ShippingAddress
     */
    public function shippingAddress(User $user): array
    {
        if ($this->filled('address_id')) {
            return $user->addresses()->findOrFail($this->integer('address_id'))->toShippingAddress();
        }

        $input = $this->safe();

        return [
            'name' => $input->string('name')->toString(),
            'phone' => $input->string('phone')->toString(),
            'line1' => $input->string('line1')->toString(),
            'line2' => $input->filled('line2') ? $input->string('line2')->toString() : null,
            'city' => $input->string('city')->toString(),
            'state' => $input->string('state')->toString(),
            'postal_code' => $input->string('postal_code')->toString(),
            'country' => $input->string('country')->toString(),
        ];
    }

    /**
     * Determine whether to keep the new address for next time.
     */
    public function shouldSaveAddress(): bool
    {
        return ! $this->filled('address_id') && $this->boolean('save_address');
    }
}
