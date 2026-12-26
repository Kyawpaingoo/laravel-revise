<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\AddProductImage;
use App\Actions\Catalog\DeleteProductImage;
use App\Actions\Catalog\ReorderProductImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReorderProductImagesRequest;
use App\Http\Requests\Admin\StoreProductImageRequest;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

class ProductImageController extends Controller
{
    /**
     * Upload an image to the product.
     */
    public function store(StoreProductImageRequest $request, Product $product, AddProductImage $addProductImage): RedirectResponse
    {
        /** @var UploadedFile $file */
        $file = $request->validated('image');

        $addProductImage->handle($product, $file);

        return back()->with('status', __('Image uploaded.'));
    }

    /**
     * Save the display order of the product's images.
     */
    public function reorder(ReorderProductImagesRequest $request, Product $product, ReorderProductImages $reorderProductImages): RedirectResponse
    {
        $reorderProductImages->handle($product, $request->imageIds());

        return back()->with('status', __('Image order saved.'));
    }

    /**
     * Delete the image.
     */
    public function destroy(Product $product, ProductImage $image, DeleteProductImage $deleteProductImage): RedirectResponse
    {
        Gate::authorize('update', $product);

        $deleteProductImage->handle($image);

        return back()->with('status', __('Image deleted.'));
    }
}
