<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\CreateCategory;
use App\Actions\Catalog\DeleteCategory;
use App\Actions\Catalog\ImportCategories;
use App\Actions\Catalog\ListCategories;
use App\Actions\Catalog\ListCategoryTree;
use App\Actions\Catalog\UpdateCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Support\DateRange;
use App\Support\Excel;
use App\Support\ListSort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CategoryController extends Controller
{
    public function __construct(
        protected ListCategoryTree $listCategoryTree,
        protected ListCategories $listCategories,
    ) {}

    /**
     * List the categories.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Category::class);

        return $this->renderIndex($request);
    }

    /**
     * Download all categories, in the format that can be imported.
     */
    public function download(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Category::class);

        $rows = $this->listCategories->all(ListSort::fromRequest($request, ListCategories::SORTABLE));
        $slugs = $rows->pluck('category.slug', 'category.id');

        return Excel::download('categories-'.DateRange::today()->toDateString().'.xlsx', [[
            'name' => 'Categories',
            'header' => [...array_values(ImportCategories::COLUMNS), 'Products', 'Created at'],
            'rows' => $rows->map(fn (array $row): array => [
                $row['category']->name,
                $row['category']->slug,
                $slugs->get($row['category']->parent_id),
                $row['category']->position,
                $row['category']->is_active,
                (int) $row['category']->products_count,
                $row['category']->created_at,
            ]),
        ]]);
    }

    /**
     * Show the form for importing categories.
     */
    public function createImport(Request $request): Response
    {
        Gate::authorize('create', Category::class);

        return $this->renderIndex($request, 'import');
    }

    /**
     * Show the form for a new category.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Category::class);

        return $this->renderIndex($request, 'create');
    }

    /**
     * Create a category.
     */
    public function store(StoreCategoryRequest $request, CreateCategory $createCategory): RedirectResponse
    {
        $createCategory->handle($request->categoryAttributes());

        return to_route('admin.categories.index', $this->listQuery($request))->with('status', __('Category created.'));
    }

    /**
     * Show the form for editing the category.
     */
    public function edit(Request $request, Category $category): Response
    {
        Gate::authorize('update', $category);

        return $this->renderIndex($request, 'edit', $category);
    }

    /**
     * Update the category.
     */
    public function update(UpdateCategoryRequest $request, Category $category, UpdateCategory $updateCategory): RedirectResponse
    {
        $updateCategory->handle($category, $request->categoryAttributes());

        return to_route('admin.categories.index', $this->listQuery($request))->with('status', __('Category updated.'));
    }

    /**
     * Delete the category.
     */
    public function destroy(Request $request, Category $category, DeleteCategory $deleteCategory): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $blockedReason = $deleteCategory->handle($category);

        if ($blockedReason !== null) {
            return back()->with('error', $blockedReason);
        }

        return to_route('admin.categories.index', $this->listQuery($request))->with('status', __('Category deleted.'));
    }

    /**
     * Render the list, with the create, edit or import form open over it if given.
     *
     * @param  'create'|'edit'|'import'|null  $form
     */
    protected function renderIndex(Request $request, ?string $form = null, ?Category $category = null): Response
    {
        $sort = ListSort::fromRequest($request, ListCategories::SORTABLE);

        return Inertia::render('admin/categories/index', [
            'form' => $form,
            'category' => $category?->only(['id', 'parent_id', 'name', 'slug', 'is_active', 'position']),
            'parents' => in_array($form, [null, 'import'], true) ? [] : $this->parentOptions($category),
            'categories' => $this->listCategories->handle($sort)
                ->withPath(route('admin.categories.index'))
                ->appends($this->listQuery($request))
                ->through(fn (array $row): array => [
                    'id' => $row['category']->id,
                    'name' => $row['category']->name,
                    'depth' => $row['depth'],
                    'parent_name' => $row['parent_name'],
                    'slug' => $row['category']->slug,
                    'is_active' => $row['category']->is_active,
                    'position' => $row['category']->position,
                    'products_count' => (int) $row['category']->products_count,
                    'children_count' => (int) $row['category']->children_count,
                    'created_at' => $row['category']->created_at?->toIso8601String(),
                ]),
            'sort' => $sort,
        ]);
    }

    /**
     * Get the page and sort of the list, so that it stays the same while
     * categories are created, edited and deleted.
     *
     * @return array<string, mixed>
     */
    protected function listQuery(Request $request): array
    {
        return Arr::only($request->query(), ['page', 'sort', 'direction']);
    }

    /**
     * List the categories that can be chosen as a parent.
     *
     * @return list<array{id: int, name: string, depth: int}>
     */
    protected function parentOptions(?Category $except = null): array
    {
        return array_map(fn (array $row): array => [
            'id' => $row['category']->id,
            'name' => $row['category']->name,
            'depth' => $row['depth'],
        ], $this->listCategoryTree->handle($except));
    }
}
