<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\ImportProducts;
use App\Actions\Catalog\ListCategoryTree;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportProductRequest;
use App\Models\Product;
use App\Models\User;
use App\Support\Excel;
use App\Support\ImportSummary;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductImportController extends Controller
{
    /**
     * Create the products in the uploaded workbook.
     */
    public function store(ImportProductRequest $request, ImportProducts $importProducts, #[CurrentUser] User $admin): RedirectResponse
    {
        $rows = Excel::readUpload($request->file('file')->path(), ImportProducts::COLUMNS, ImportProducts::REQUIRED_COLUMNS);
        $result = $importProducts->handle($rows, $admin);

        return to_route('admin.products.index')->with('status', ImportSummary::describe(
            __(':products and :skus created.', [
                'products' => trans_choice(':count product|:count products', $result['created']),
                'skus' => trans_choice(':count SKU|:count SKUs', $result['skus']),
            ]),
            $result['skipped'],
        ));
    }

    /**
     * Download an example workbook to fill in, with the slugs of the store's
     * categories.
     */
    public function sample(ListCategoryTree $listCategoryTree): StreamedResponse
    {
        Gate::authorize('create', Product::class);

        $categories = $listCategoryTree->handle();
        $categorySlug = $categories[0]['category']->slug ?? 'sample-clothing';

        return Excel::download('products-sample.xlsx', [
            [
                'name' => 'Products',
                'header' => array_values(ImportProducts::COLUMNS),
                'rows' => [
                    ['Sample Cotton Tee', 'sample-cotton-tee', $categorySlug, 'Soft cotton, regular fit.', 'Draft', 'Size', 'M', 'Color', 'Black', null, null, 'SAMPLE-TEE-M-BLACK', 39000.0, 45000.0, 20, 'Yes'],
                    ['Sample Cotton Tee', 'sample-cotton-tee', null, null, null, 'Size', 'L', 'Color', 'Black', null, null, 'SAMPLE-TEE-L-BLACK', 39000.0, null, 15, 'Yes'],
                    ['Sample Tote Bag', 'sample-tote-bag', $categorySlug, 'A product without options has one row.', 'Draft', null, null, null, null, null, null, 'SAMPLE-TOTE', 25000.0, null, 40, 'Yes'],
                ],
            ],
            [
                'name' => 'Instructions',
                'header' => ['Column', 'Required', 'What to enter'],
                'rows' => [
                    [null, null, 'Each row is one SKU. Repeat the product name and slug on every row of the same product.'],
                    ['Product name', 'Yes', 'The name customers see.'],
                    ['Product slug', 'No', 'Used in the web address: lowercase letters, numbers and hyphens. Left blank, it is made from the name. A product whose slug already exists is skipped with all its rows.'],
                    ['Category slug', 'Yes', 'The slug of a category in the store. They are listed on the Categories sheet.'],
                    ['Description', 'No', 'Plain text, at most 10,000 characters.'],
                    ['Status', 'No', 'Draft or Active. Blank means Draft.'],
                    ['Option 1-3 name', 'No', 'What customers choose, such as Size. The same on every row of the product.'],
                    ['Option 1-3 value', 'With an option', 'The value this SKU has, such as M.'],
                    ['SKU code', 'Yes', 'Letters A-Z, digits, dots, dashes and underscores. A SKU whose code already exists is skipped. Leave all SKU columns blank to add a product without SKUs.'],
                    ['Price (MMK)', 'Yes', 'An amount in kyat, such as 39000.'],
                    ['Compare-at price (MMK)', 'No', 'The old price of a product on sale. Must be higher than the price.'],
                    ['Stock', 'Yes', 'A whole number from 0.'],
                    ['SKU active', 'No', 'Yes or No. Blank means Yes.'],
                    [null, null, 'The category, description and status are read from the first row of each product and can be blank on the others. Images are added on the product page.'],
                    [null, null, 'Replace the sample rows on the first sheet. Keep the headings. One file can have up to '.Excel::MAX_IMPORT_ROWS.' rows.'],
                ],
            ],
            [
                'name' => 'Categories',
                'header' => ['Category slug', 'Category'],
                'rows' => array_map(fn (array $row): array => [$row['category']->slug, $row['category']->name], $categories),
            ],
        ]);
    }
}
