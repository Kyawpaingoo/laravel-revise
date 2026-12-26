<?php

namespace App\Actions\Catalog;

use App\Models\Category;
use Illuminate\Support\Facades\DB;

class DeleteCategory
{
    /**
     * Delete a category unless it still has subcategories or products.
     *
     * Deleted products do not count; the foreign key clears their category. The
     * row lock stops anything being added to the category during the check.
     *
     * @return string|null Why the category was kept, or null when it was deleted.
     */
    public function handle(Category $category): ?string
    {
        return DB::transaction(function () use ($category): ?string {
            $category = Category::query()->lockForUpdate()->findOrFail($category->id);

            $hasSubcategories = $category->children()->exists();
            $hasProducts = $category->products()->exists();

            if ($hasSubcategories || $hasProducts) {
                return match (true) {
                    ! $hasProducts => __('":name" cannot be deleted. Move or delete its subcategories first.', ['name' => $category->name]),
                    ! $hasSubcategories => __('":name" cannot be deleted. Move or delete its products first.', ['name' => $category->name]),
                    default => __('":name" cannot be deleted. Move or delete its subcategories and products first.', ['name' => $category->name]),
                };
            }

            $category->delete();

            return null;
        });
    }
}
