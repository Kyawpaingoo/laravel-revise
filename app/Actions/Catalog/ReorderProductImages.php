<?php

namespace App\Actions\Catalog;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReorderProductImages
{
    /**
     * Give the product's images the positions 0..n-1 in the given order.
     *
     * @param  list<int>  $imageIds  Exactly the ids of the product's current images.
     *
     * @throws ValidationException
     */
    public function handle(Product $product, array $imageIds): void
    {
        DB::transaction(function () use ($product, $imageIds): void {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);
            $images = $lockedProduct->images()->get()->keyBy('id');

            $sortedImageIds = $imageIds;
            sort($sortedImageIds);

            if ($sortedImageIds !== $images->keys()->sort()->values()->all()) {
                throw ValidationException::withMessages([
                    'images' => __('The images of this product have changed. Reload the page and try again.'),
                ]);
            }

            foreach ($imageIds as $position => $imageId) {
                $images->get($imageId)?->update(['position' => $position]);
            }
        });
    }
}
