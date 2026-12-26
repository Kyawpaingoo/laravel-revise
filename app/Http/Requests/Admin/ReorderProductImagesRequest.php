<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReorderProductImagesRequest extends FormRequest
{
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
     * Whether the ids are exactly the product's images is checked by the
     * ReorderProductImages action, while the product is locked.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'images' => ['required', 'list'],
            'images.*' => ['integer'],
        ];
    }

    /**
     * Get the image ids in their new order.
     *
     * @return list<int>
     */
    public function imageIds(): array
    {
        return array_map(intval(...), array_values($this->array('images')));
    }
}
