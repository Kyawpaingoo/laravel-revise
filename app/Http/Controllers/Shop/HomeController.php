<?php

namespace App\Http\Controllers\Shop;

use App\Actions\Catalog\ListStoreCategories;
use App\Actions\Catalog\ListStoreProducts;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    protected const int LATEST_PRODUCTS = 8;

    /**
     * Show the store's landing page.
     */
    public function __invoke(ListStoreCategories $listStoreCategories, ListStoreProducts $listStoreProducts): Response
    {
        return Inertia::render('shop/home', [
            'categories' => array_values(array_filter(
                $listStoreCategories->handle(),
                fn (array $category): bool => $category['depth'] === 0,
            )),
            'products' => array_slice($listStoreProducts->handle()['items'], 0, self::LATEST_PRODUCTS),
        ]);
    }
}
