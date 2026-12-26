<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Reads the product list filters. Unusable values are ignored rather than
 * rejected, so an outdated or mistyped link still shows a list.
 */
class IndexProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Product::class) ?? false;
    }

    /**
     * Get the search text, or an empty string when there is none.
     */
    public function search(): string
    {
        $search = $this->query('search');

        if (! is_string($search)) {
            return '';
        }

        // PostgreSQL rejects null bytes and invalid UTF-8 with an error.
        return mb_substr(trim(str_replace("\0", '', mb_scrub($search))), 0, 255);
    }

    /**
     * Get the ID of the category to filter by. It may not exist.
     */
    public function categoryId(): ?int
    {
        $category = filter_var($this->query('category'), FILTER_VALIDATE_INT);

        return $category === false ? null : $category;
    }

    /**
     * Get the status to filter by.
     */
    public function status(): ?ProductStatus
    {
        $status = $this->query('status');

        return is_string($status) ? ProductStatus::tryFrom($status) : null;
    }
}
