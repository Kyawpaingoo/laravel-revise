<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\GenerateMissingSkus;
use App\Actions\Catalog\UpdateSku;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSkuRequest;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ProductSkuController extends Controller
{
    /**
     * Generate the missing SKUs for the product.
     */
    public function store(Product $product, GenerateMissingSkus $generateMissingSkus): RedirectResponse
    {
        Gate::authorize('update', $product);

        $count = $generateMissingSkus->handle($product);

        return back()->with('status', $count === 0
            ? __('No SKUs were missing.')
            : trans_choice('{1} :count SKU added.|[2,*] :count SKUs added.', $count));
    }

    /**
     * Update the SKU.
     */
    public function update(UpdateSkuRequest $request, Product $product, Sku $sku, UpdateSku $updateSku, #[CurrentUser] User $user): RedirectResponse
    {
        $updateSku->handle(
            $sku,
            [
                'code' => $request->string('code')->toString(),
                'price_cents' => $request->integer('price_cents'),
                'compare_at_price_cents' => $request->filled('compare_at_price_cents') ? $request->integer('compare_at_price_cents') : null,
                'is_active' => $request->boolean('is_active'),
            ],
            $request->integer('stock'),
            $request->integer('expected_stock'),
            $user,
        );

        return back()->with('status', __('SKU :code saved.', ['code' => $request->string('code')]));
    }

    /**
     * Delete the SKU.
     */
    public function destroy(Product $product, Sku $sku): RedirectResponse
    {
        Gate::authorize('update', $product);

        $sku->delete();

        return back()->with('status', __('SKU :code deleted.', ['code' => $sku->code]));
    }
}
