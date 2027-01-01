<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;

class ImportProductRequest extends ImportRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Product::class) ?? false;
    }
}
