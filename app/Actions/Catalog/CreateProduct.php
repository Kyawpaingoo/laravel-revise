<?php

namespace App\Actions\Catalog;

use App\Enums\ProductStatus;
use App\Models\Product;

class CreateProduct
{
    public function __construct(protected GenerateUniqueSlug $generateUniqueSlug) {}

    /**
     * Create a product as a draft, since it has no images or SKUs to sell yet.
     *
     * Without a slug, a unique one is made from the name.
     */
    public function handle(string $name, int $categoryId, ?string $slug = null, ?string $description = null): Product
    {
        return Product::create([
            'category_id' => $categoryId,
            'name' => $name,
            'slug' => $slug ?? $this->generateUniqueSlug->handle(Product::class, $name),
            'description' => $description,
            'status' => ProductStatus::Draft,
        ]);
    }
}
