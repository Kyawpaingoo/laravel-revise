<?php

namespace App\Actions\Catalog;

use App\Models\Category;
use Illuminate\Support\Collection;

class ListCategoryTree
{
    /**
     * List every category in tree order, each directly after its parent.
     *
     * Pass a category to leave out it and everything nested under it, e.g. to
     * offer only valid parents.
     *
     * @return list<array{category: Category, depth: int}>
     */
    public function handle(?Category $except = null): array
    {
        $childrenByParent = Category::query()
            ->withCount(['products', 'children'])
            ->orderBy('position')
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (Category $category): int => $category->parent_id ?? 0);

        return $this->flatten($childrenByParent, 0, 0, $except);
    }

    /**
     * @param  Collection<int, covariant Collection<int, Category>>  $childrenByParent
     * @return list<array{category: Category, depth: int}>
     */
    protected function flatten(Collection $childrenByParent, int $parentId, int $depth, ?Category $except): array
    {
        $rows = [];

        foreach ($childrenByParent->get($parentId, new Collection) as $category) {
            if ($except?->is($category)) {
                continue;
            }

            $rows[] = ['category' => $category, 'depth' => $depth];

            array_push($rows, ...$this->flatten($childrenByParent, $category->id, $depth + 1, $except));
        }

        return $rows;
    }
}
