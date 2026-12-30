<?php

namespace App\Actions\Catalog;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeleteProductImage
{
    /**
     * Delete the image, and its file once the deletion is committed.
     *
     * The product row is locked so the set of images cannot change while
     * another request reorders them.
     */
    public function handle(ProductImage $image): void
    {
        DB::transaction(function () use ($image): void {
            Product::withTrashed()->lockForUpdate()->findOrFail($image->product_id);

            $image->delete();

            DB::afterCommit(function () use ($image): void {
                Storage::disk(ProductImage::disk())->delete($image->path);
            });
        });
    }
}
