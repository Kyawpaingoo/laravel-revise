<?php

namespace App\Http\Controllers\Shop;

use App\Actions\Catalog\FindStoreProduct;
use App\Actions\Catalog\ListStoreCategories;
use App\Actions\Catalog\ListStoreProducts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\IndexProductRequest;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /**
     * List the products for sale.
     */
    public function index(IndexProductRequest $request, ListStoreCategories $listStoreCategories, ListStoreProducts $listStoreProducts): Response
    {
        $categories = $listStoreCategories->handle();
        $category = array_column($categories, null, 'slug')[$request->categorySlug()] ?? null;

        abort_if($category === null && $request->categorySlug() !== '', 404);

        $products = $listStoreProducts->handle($request->search(), $category['id'] ?? null, $request->sort(), $request->page());

        return Inertia::render('shop/products/index', [
            'products' => (new LengthAwarePaginator(
                $products['items'],
                $products['total'],
                ListStoreProducts::PER_PAGE,
                $request->page(),
                ['path' => $request->url()],
            ))->withQueryString(),
            'filters' => [
                'search' => $request->search(),
                'category' => $category['slug'] ?? null,
                'sort' => $request->sort(),
            ],
            'categories' => $categories,
        ]);
    }

    /**
     * Show a product for sale.
     */
    public function show(string $slug, FindStoreProduct $findStoreProduct): Response
    {
        $product = $findStoreProduct->handle($slug);

        abort_if($product === null, 404);

        return Inertia::render('shop/products/show', ['product' => $product]);
    }
}
