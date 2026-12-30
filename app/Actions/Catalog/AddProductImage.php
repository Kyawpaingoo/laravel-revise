<?php

namespace App\Actions\Catalog;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AddProductImage
{
    /**
     * The number of images a product can have.
     */
    public const int MAX_IMAGES = 10;

    /**
     * Store the file and append it to the product's images.
     *
     * The product row is locked while counting, so parallel uploads cannot
     * exceed the limit. The file is removed again when no image is created.
     * Browsers may cache it for good, because every upload gets a new name.
     *
     * @throws ValidationException
     */
    public function handle(Product $product, UploadedFile $file): ProductImage
    {
        $path = $file->store('products/'.$product->id, [
            'disk' => ProductImage::disk(),
            'CacheControl' => 'public, max-age=31536000, immutable',
        ]);

        if ($path === false) {
            throw new RuntimeException('The product image could not be stored.');
        }

        try {
            return DB::transaction(function () use ($product, $path): ProductImage {
                $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);

                if ($lockedProduct->images()->count() >= self::MAX_IMAGES) {
                    throw ValidationException::withMessages([
                        'image' => __('A product can have at most :max images.', ['max' => self::MAX_IMAGES]),
                    ]);
                }

                $lastPosition = $lockedProduct->images()->max('position');

                return $lockedProduct->images()->create([
                    'path' => $path,
                    'position' => $lastPosition === null ? 0 : $lastPosition + 1,
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk(ProductImage::disk())->delete($path);

            throw $exception;
        }
    }
}
