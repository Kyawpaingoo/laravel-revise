<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSkuRequest extends FormRequest
{
    public const int MAX_PRICE_CENTS = 999_999_999;

    public const int MAX_STOCK = 1_000_000;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('product')) ?? false;
    }

    /**
     * Store codes in upper case, so codes differing only in case count as duplicates.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => Str::upper($this->input('code'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:255', 'regex:/\A[A-Z0-9][A-Z0-9._-]*\z/', Rule::unique('skus')->ignore($this->route('sku'))],
            'price_cents' => ['required', 'integer', 'min:0', 'max:'.self::MAX_PRICE_CENTS],
            'compare_at_price_cents' => ['present', 'nullable', 'integer', 'max:'.self::MAX_PRICE_CENTS, 'gt:price_cents'],
            'stock' => ['required', 'integer', 'min:0', 'max:'.self::MAX_STOCK],
            'expected_stock' => ['required', 'integer'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * Prices are sent in pyas but typed in kyat, so limits are given in kyat.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => __('Use only letters A-Z, digits, dots, dashes and underscores, starting with a letter or digit.'),
            'price_cents.max' => __('The price can be at most 9,999,999.99 Ks.'),
            'compare_at_price_cents.max' => __('The compare-at price can be at most 9,999,999.99 Ks.'),
            'compare_at_price_cents.gt' => __('The compare-at price must be higher than the price.'),
        ];
    }

    /**
     * Get custom attribute names for the fields.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'price_cents' => __('price'),
            'compare_at_price_cents' => __('compare-at price'),
        ];
    }

    /**
     * Get the checks that span several fields.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['price_cents', 'is_active'])) {
                    return;
                }

                if ($this->boolean('is_active') && $this->integer('price_cents') === 0) {
                    $validator->errors()->add('price_cents', __('An active SKU needs a price above zero.'));
                }
            },
        ];
    }
}
