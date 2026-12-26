<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Validation\Rules\Unique;

class UpdateCategoryRequest extends StoreCategoryRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->category()) ?? false;
    }

    /**
     * Get the rule that keeps slugs unique, ignoring the category being updated.
     */
    protected function uniqueSlug(): Unique
    {
        return parent::uniqueSlug()->ignore($this->category());
    }

    /**
     * Get the category being updated.
     */
    protected function category(): Category
    {
        /** @var Category */
        return $this->route('category');
    }
}
