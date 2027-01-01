<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;

class ImportCategoryRequest extends ImportRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Category::class) ?? false;
    }
}
