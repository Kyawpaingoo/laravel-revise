<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\CreateCategory;
use App\Actions\Catalog\DeleteCategory;
use App\Actions\Catalog\ListCategoryTree;
use App\Actions\Catalog\UpdateCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function __construct(protected ListCategoryTree $listCategoryTree) {}

    /**
     * List the categories.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', Category::class);

        return Inertia::render('admin/categories/index', [
            'categories' => array_map(fn (array $row): array => [
                'id' => $row['category']->id,
                'name' => $row['category']->name,
                'depth' => $row['depth'],
                'slug' => $row['category']->slug,
                'is_active' => $row['category']->is_active,
                'position' => $row['category']->position,
                'products_count' => (int) $row['category']->products_count,
                'children_count' => (int) $row['category']->children_count,
            ], $this->listCategoryTree->handle()),
        ]);
    }

    /**
     * Show the form for a new category.
     */
    public function create(): Response
    {
        Gate::authorize('create', Category::class);

        return Inertia::render('admin/categories/create', [
            'parents' => $this->parentOptions(),
        ]);
    }

    /**
     * Create a category.
     */
    public function store(StoreCategoryRequest $request, CreateCategory $createCategory): RedirectResponse
    {
        $createCategory->handle($request->categoryAttributes());

        return to_route('admin.categories.index')->with('status', __('Category created.'));
    }

    /**
     * Show the form for editing the category.
     */
    public function edit(Category $category): Response
    {
        Gate::authorize('update', $category);

        return Inertia::render('admin/categories/edit', [
            'category' => $category->only(['id', 'parent_id', 'name', 'slug', 'is_active', 'position']),
            'parents' => $this->parentOptions($category),
        ]);
    }

    /**
     * Update the category.
     */
    public function update(UpdateCategoryRequest $request, Category $category, UpdateCategory $updateCategory): RedirectResponse
    {
        $updateCategory->handle($category, $request->categoryAttributes());

        return to_route('admin.categories.index')->with('status', __('Category updated.'));
    }

    /**
     * Delete the category.
     */
    public function destroy(Category $category, DeleteCategory $deleteCategory): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $blockedReason = $deleteCategory->handle($category);

        if ($blockedReason !== null) {
            return back()->with('error', $blockedReason);
        }

        return to_route('admin.categories.index')->with('status', __('Category deleted.'));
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
