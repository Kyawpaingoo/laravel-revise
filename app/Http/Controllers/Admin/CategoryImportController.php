<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\ImportCategories;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportCategoryRequest;
use App\Models\Category;
use App\Support\Excel;
use App\Support\ImportSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CategoryImportController extends Controller
{
    /**
     * Create the categories in the uploaded workbook.
     */
    public function store(ImportCategoryRequest $request, ImportCategories $importCategories): RedirectResponse
    {
        $rows = Excel::readUpload($request->file('file')->path(), ImportCategories::COLUMNS, ImportCategories::REQUIRED_COLUMNS);
        $result = $importCategories->handle($rows);

        return to_route('admin.categories.index')->with('status', ImportSummary::describe(
            trans_choice(':count category created.|:count categories created.', $result['created']),
            $result['skipped'],
        ));
    }

    /**
     * Download an example workbook to fill in.
     */
    public function sample(): StreamedResponse
    {
        Gate::authorize('create', Category::class);

        return Excel::download('categories-sample.xlsx', [
            [
                'name' => 'Categories',
                'header' => array_values(ImportCategories::COLUMNS),
                'rows' => [
                    ['Sample Clothing', 'sample-clothing', null, 0, 'Yes'],
                    ['Sample T-Shirts', 'sample-t-shirts', 'sample-clothing', 1, 'Yes'],
                    ['Sample Accessories', 'sample-accessories', null, 2, 'No'],
                ],
            ],
            [
                'name' => 'Instructions',
                'header' => ['Column', 'Required', 'What to enter'],
                'rows' => [
                    ['Name', 'Yes', 'The name customers see.'],
                    ['Slug', 'No', 'Used in the web address: lowercase letters, numbers and hyphens. Left blank, it is made from the name. A category whose slug already exists is skipped.'],
                    ['Parent slug', 'No', 'The slug of the category above this one, from this file or already in the store. Blank means top level.'],
                    ['Position', 'No', 'Lower numbers are listed first. Blank means 0.'],
                    ['Active', 'No', 'Yes or No. Blank means Yes.'],
                    [null, null, 'Replace the sample rows on the first sheet. Keep the headings. One file can have up to '.Excel::MAX_IMPORT_ROWS.' rows.'],
                ],
            ],
        ]);
    }
}
