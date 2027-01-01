<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\CreateProduct;
use App\Actions\Catalog\ImportProducts;
use App\Actions\Catalog\ListCategoryTree;
use App\Actions\Catalog\ListProducts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexProductRequest;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductOptionsRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\Sku;
use App\Support\DateRange;
use App\Support\Excel;
use App\Support\ListSort;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    /**
     * List the products.
     */
    public function index(IndexProductRequest $request, ListCategoryTree $listCategoryTree, ListProducts $listProducts): Response
    {
        return $this->renderIndex($request, $listCategoryTree, $listProducts);
    }

    /**
     * Show the form for importing products.
     */
    public function createImport(IndexProductRequest $request, ListCategoryTree $listCategoryTree, ListProducts $listProducts): Response
    {
        Gate::authorize('create', Product::class);

        return $this->renderIndex($request, $listCategoryTree, $listProducts, 'import');
    }

    /**
     * Download the products that match the filters, on all pages, in the format
     * that can be imported.
     */
    public function download(IndexProductRequest $request, ListCategoryTree $listCategoryTree, ListProducts $listProducts): StreamedResponse
    {
        $products = $listProducts->query(
            $request->search(),
            $this->categoryIdsWithin($listCategoryTree->handle(), $request->categoryId()),
            $request->status(),
            ListSort::fromRequest($request, ListProducts::SORTABLE),
        )->with(['options', 'skus.optionValues']);

        return Excel::download('products-'.DateRange::today()->toDateString().'.xlsx', [[
            'name' => 'Products',
            'header' => [...array_values(ImportProducts::COLUMNS), 'Category', 'Created at'],
            'rows' => $products->lazy(200)->flatMap($this->exportRows(...)),
        ]]);
    }

    /**
     * Render the list, with the import form open over it if given.
     *
     * @param  'import'|null  $form
     */
    protected function renderIndex(IndexProductRequest $request, ListCategoryTree $listCategoryTree, ListProducts $listProducts, ?string $form = null): Response
    {
        $categoryTree = $listCategoryTree->handle();
        $categoryIds = $this->categoryIdsWithin($categoryTree, $request->categoryId());

        $sort = ListSort::fromRequest($request, ListProducts::SORTABLE);

        $products = $listProducts->handle($request->search(), $categoryIds, $request->status(), $sort)
            ->withPath(route('admin.products.index'))
            ->withQueryString()
            ->through(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'status' => $product->status,
                'category_name' => $product->category?->name,
                'image_url' => $product->images->first()?->url(),
                'skus_count' => (int) $product->getAttribute('skus_count'),
                'total_stock' => (int) $product->getAttribute('skus_sum_stock'),
                'created_at' => $product->created_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/products/index', [
            'form' => $form,
            'products' => $products,
            'filters' => [
                'search' => $request->search(),
                'category' => $categoryIds === null ? null : $request->categoryId(),
                'status' => $request->status(),
            ],
            'sort' => $sort,
            'categories' => $this->categoryOptions($categoryTree),
        ]);
    }

    /**
     * Show the form for a new product.
     */
    public function create(ListCategoryTree $listCategoryTree): Response
    {
        Gate::authorize('create', Product::class);

        return Inertia::render('admin/products/create', [
            'categories' => $this->categoryOptions($listCategoryTree->handle()),
        ]);
    }

    /**
     * Create a product.
     */
    public function store(StoreProductRequest $request, CreateProduct $createProduct): RedirectResponse
    {
        $product = $createProduct->handle(
            name: $request->validated('name'),
            categoryId: $request->integer('category_id'),
            slug: $request->validated('slug'),
            description: $request->validated('description'),
        );

        return to_route('admin.products.edit', $product)
            ->with('status', __('Product created as a draft. Now add its images and variants.'));
    }

    /**
     * Show the form for editing the product.
     */
    public function edit(Product $product, ListCategoryTree $listCategoryTree): Response
    {
        Gate::authorize('update', $product);

        return Inertia::render('admin/products/edit', [
            'product' => $this->productDetail($product),
            'categories' => $this->categoryOptions($listCategoryTree->handle()),
        ]);
    }

    /**
     * Update the product.
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        return to_route('admin.products.edit', $product)->with('status', __('Product saved.'));
    }

    /**
     * Delete the product.
     */
    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $product->delete();

        return to_route('admin.products.index')->with('status', __('Product deleted.'));
    }

    /**
     * Get the IDs of a category and everything nested under it, or null when
     * the category does not exist.
     *
     * @param  list<array{category: Category, depth: int}>  $categoryTree
     * @return non-empty-list<int>|null
     */
    protected function categoryIdsWithin(array $categoryTree, ?int $categoryId): ?array
    {
        $ids = [];
        $rootDepth = null;

        foreach ($categoryTree as ['category' => $category, 'depth' => $depth]) {
            if ($rootDepth === null) {
                if ($category->id === $categoryId) {
                    $rootDepth = $depth;
                    $ids[] = $category->id;
                }

                continue;
            }

            if ($depth <= $rootDepth) {
                break;
            }

            $ids[] = $category->id;
        }

        return $ids === [] ? null : $ids;
    }

    /**
     * @param  list<array{category: Category, depth: int}>  $categoryTree
     * @return list<array{id: int, name: string, depth: int}>
     */
    protected function categoryOptions(array $categoryTree): array
    {
        return array_map(fn (array $row): array => [
            'id' => $row['category']->id,
            'name' => $row['category']->name,
            'depth' => $row['depth'],
        ], $categoryTree);
    }

    /**
     * List the product's SKUs as rows of the import sheet. A product without
     * SKUs gets one row.
     *
     * @return list<list<bool|int|float|string|CarbonInterface|null>>
     */
    protected function exportRows(Product $product): array
    {
        $options = $product->options->pad(UpdateProductOptionsRequest::MAX_OPTIONS, null);

        return array_map(fn (?Sku $sku): array => [
            $product->name,
            $product->slug,
            $product->category?->slug,
            $product->description,
            Str::ucfirst($product->status->value),
            ...$options->flatMap(fn (?ProductOption $option): array => [
                $option?->name,
                $sku?->optionValues->firstWhere('product_option_id', $option?->id)?->value,
            ]),
            $sku?->code,
            $sku === null ? null : Excel::amount($sku->price_cents),
            $sku?->compare_at_price_cents === null ? null : Excel::amount($sku->compare_at_price_cents),
            $sku?->stock,
            $sku?->is_active,
            $product->category?->name,
            $product->created_at,
        ], $product->skus->isEmpty() ? [null] : array_values($product->skus->all()));
    }

    /**
     * Build the product payload of the edit page.
     *
     * @return array<string, mixed>
     */
    protected function productDetail(Product $product): array
    {
        $product->load([
            'images',
            'options.values' => fn (HasMany $values) => $values->withExists('skus'),
            'skus.optionValues',
        ]);

        /** @var array<int, int> $optionOrder Display order by option ID. */
        $optionOrder = $product->options->pluck('id')->flip()->all();

        return [
            'id' => $product->id,
            'category_id' => $product->category_id,
            'name' => $product->name,
            'slug' => $product->slug,
            'description' => $product->description,
            'status' => $product->status,
            'images' => $product->images->map(fn (ProductImage $image): array => [
                'id' => $image->id,
                'url' => $image->url(),
            ]),
            'options' => $product->options->map(fn (ProductOption $option): array => [
                'id' => $option->id,
                'name' => $option->name,
                'values' => $option->values->map(fn (ProductOptionValue $value): array => [
                    'id' => $value->id,
                    'value' => $value->value,
                    'is_used' => (bool) $value->getAttribute('skus_exists'),
                ]),
            ]),
            'skus' => $product->skus->map(fn (Sku $sku): array => [
                'id' => $sku->id,
                'code' => $sku->code,
                'price_cents' => $sku->price_cents,
                'compare_at_price_cents' => $sku->compare_at_price_cents,
                'stock' => $sku->stock,
                'is_active' => $sku->is_active,
                'created_at' => $sku->created_at?->toIso8601String(),
                'option_labels' => $sku->optionValues
                    ->sortBy(fn (ProductOptionValue $value): int => $optionOrder[$value->product_option_id] ?? PHP_INT_MAX)
                    ->pluck('value')
                    ->values(),
            ]),
        ];
    }
}
