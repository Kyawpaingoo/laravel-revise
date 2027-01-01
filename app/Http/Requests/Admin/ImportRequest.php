<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

abstract class ImportRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => ['bail', 'required', 'file', 'extensions:xlsx', 'max:2048'],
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
            'file.required' => __('Choose an Excel file.'),
            'file.extensions' => __('The file must be an Excel workbook (.xlsx).'),
            'file.max' => __('The file must not be larger than 2 MB.'),
            'file.uploaded' => __('The file could not be uploaded. It must not be larger than 2 MB.'),
        ];
    }
}
