<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\SaveProductOptions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProductOptionsRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;

class ProductOptionController extends Controller
{
    /**
     * Save the product's whole set of options and values.
     */
    public function update(UpdateProductOptionsRequest $request, Product $product, SaveProductOptions $saveProductOptions): RedirectResponse
    {
        $saveProductOptions->handle($product, $request->options());

        return back()->with('status', __('Options saved.'));
    }
}
