<?php

namespace App\Actions\Catalog;

use App\Models\Category;

class CreateCategory
{
    public function __construct(protected GenerateUniqueSlug $generateUniqueSlug) {}

    /**
     * Create a category, building its slug from the name when none is given.
     *
     * @param  array{name: string, slug: string|null, parent_id: int|null, position: int, is_active: bool}  $attributes
     */
    public function handle(array $attributes): Category
    {
        $attributes['slug'] ??= $this->generateUniqueSlug->handle(Category::class, $attributes['name']);

        return Category::query()->create($attributes);
    }
}
