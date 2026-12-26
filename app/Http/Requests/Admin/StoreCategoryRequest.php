<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class StoreCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Category::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $this->uniqueSlug()],
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'position' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'is_active' => ['required', 'boolean'],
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
            'slug.regex' => __('The slug may only contain lowercase letters, numbers and single hyphens between them.'),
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
            'parent_id' => __('parent category'),
        ];
    }

    /**
     * Get the validated input as category attributes.
     *
     * @return array{name: string, slug: string|null, parent_id: int|null, position: int, is_active: bool}
     */
    public function categoryAttributes(): array
    {
        $input = $this->safe();

        return [
            'name' => $input->string('name')->toString(),
            'slug' => $input->filled('slug') ? $input->string('slug')->toString() : null,
            'parent_id' => $input->filled('parent_id') ? $input->integer('parent_id') : null,
            'position' => $input->integer('position'),
            'is_active' => $input->boolean('is_active'),
        ];
    }

    /**
     * Browsers leave unchecked checkboxes out of the request, so a missing value means inactive.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    /**
     * Get the rule that keeps slugs unique.
     */
    protected function uniqueSlug(): Unique
    {
        return Rule::unique('categories', 'slug');
    }
}
