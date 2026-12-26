<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class UpdateProductOptionsRequest extends FormRequest
{
    public const int MAX_OPTIONS = 3;

    public const int MAX_VALUES = 20;

    public const int MAX_COMBINATIONS = 100;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('product')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'options' => ['present', 'list', 'max:'.self::MAX_OPTIONS],
            'options.*' => ['required', 'array'],
            'options.*.id' => ['nullable', 'integer', 'distinct'],
            'options.*.name' => ['required', 'string', 'max:255'],
            'options.*.values' => ['required', 'list', 'max:'.self::MAX_VALUES],
            'options.*.values.*' => ['required', 'array'],
            'options.*.values.*.id' => ['nullable', 'integer', 'distinct'],
            'options.*.values.*.value' => ['required', 'string', 'max:255'],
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
            'options.max' => __('A product can have at most :max options.'),
            'options.*.values.required' => __('Add at least one value.'),
            'options.*.values.max' => __('An option can have at most :max values.'),
        ];
    }

    /**
     * Get custom attribute names for the nested fields.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'options.*.id' => __('option'),
            'options.*.name' => __('option name'),
            'options.*.values.*.id' => __('value'),
            'options.*.values.*.value' => __('value'),
        ];
    }

    /**
     * Get the checks that span several options or values.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $names = [];
                $combinations = 1;

                foreach ($this->options() as $optionIndex => $option) {
                    $name = Str::lower($option['name']);

                    if (in_array($name, $names, true)) {
                        $validator->errors()->add("options.$optionIndex.name", __('Another option already has this name.'));
                    }

                    $names[] = $name;
                    $values = [];

                    foreach ($option['values'] as $valueIndex => $value) {
                        $label = Str::lower($value['value']);

                        if (in_array($label, $values, true)) {
                            $validator->errors()->add("options.$optionIndex.values.$valueIndex.value", __('This option already has this value.'));
                        }

                        $values[] = $label;
                    }

                    $combinations *= count($values);
                }

                if ($combinations > self::MAX_COMBINATIONS) {
                    $validator->errors()->add('options', __('These options make :count combinations. The most a product can have is :max.', [
                        'count' => $combinations,
                        'max' => self::MAX_COMBINATIONS,
                    ]));
                }
            },
        ];
    }

    /**
     * Get the submitted options in display order.
     *
     * @return list<array{id: int|null, name: string, values: list<array{id: int|null, value: string}>}>
     */
    public function options(): array
    {
        return array_map(fn (array $option): array => [
            'id' => isset($option['id']) ? (int) $option['id'] : null,
            'name' => Str::trim($option['name']),
            'values' => array_map(fn (array $value): array => [
                'id' => isset($value['id']) ? (int) $value['id'] : null,
                'value' => Str::trim($value['value']),
            ], array_values($option['values'])),
        ], array_values((array) $this->input('options')));
    }
}
