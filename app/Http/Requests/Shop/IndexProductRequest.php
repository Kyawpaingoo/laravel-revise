<?php

namespace App\Http\Requests\Shop;

use App\Enums\ProductSort;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Reads the storefront's product filters. Unusable values are ignored rather
 * than rejected, so an outdated or mistyped link still shows products.
 */
class IndexProductRequest extends FormRequest
{
    /**
     * Get the search text, or an empty string when there is none.
     */
    public function search(): string
    {
        // PostgreSQL rejects null bytes and invalid UTF-8 with an error.
        return mb_substr(trim(str_replace("\0", '', mb_scrub($this->text('search')))), 0, 100);
    }

    /**
     * Get the slug of the category to filter by, or an empty string for all.
     */
    public function categorySlug(): string
    {
        return $this->text('category');
    }

    /**
     * Get the order to list the products in.
     */
    public function sort(): ProductSort
    {
        return ProductSort::tryFrom($this->text('sort')) ?? ProductSort::Newest;
    }

    /**
     * Get the page number, limited so that its offset always fits an integer.
     */
    public function page(): int
    {
        return min(max(1, (int) $this->text('page')), 100_000);
    }

    protected function text(string $key): string
    {
        $value = $this->query($key);

        return is_string($value) ? $value : '';
    }
}
