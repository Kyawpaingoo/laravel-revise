<?php

namespace App\Http\Requests\Shop;

use App\Actions\Cart\SetCartQuantity;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCartItemRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * Whether the SKU can be bought is checked by the SetCartQuantity action.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sku_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.SetCartQuantity::MAX_QUANTITY],
        ];
    }
}
