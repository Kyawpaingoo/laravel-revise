<?php

namespace App\Actions\Catalog;

use App\Models\Category;
use App\Support\ListSort;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

/**
 * @phpstan-type CategoryRow array{category: Category, depth: int, parent_name: string|null}
 */
class ListCategories
{
    public const array SORTABLE = ['name', 'slug', 'products_count', 'is_active', 'created_at'];

    protected const int PER_PAGE = 10;

    public function __construct(protected ListCategoryTree $listCategoryTree) {}

    /**
     * List one page of the categories for the admin, in tree order unless a
     * sort is given. A page after the last one shows the last one.
     *
     * @return LengthAwarePaginator<int, CategoryRow>
     */
    public function handle(?ListSort $sort = null): LengthAwarePaginator
    {
        $rows = $this->all($sort);
        $lastPage = max(1, (int) ceil($rows->count() / self::PER_PAGE));
        $page = min(Paginator::resolveCurrentPage(), $lastPage);

        return new LengthAwarePaginator($rows->forPage($page, self::PER_PAGE)->values(), $rows->count(), self::PER_PAGE, $page);
    }

    /**
     * Get the same categories on all pages.
     *
     * @return Collection<int, CategoryRow>
     */
    public function all(?ListSort $sort = null): Collection
    {
        $names = [];
        $rows = [];

        // Parents come before their children, so their names are known by then.
        foreach ($this->listCategoryTree->handle() as ['category' => $category, 'depth' => $depth]) {
            $names[$category->id] = $category->name;
            $rows[] = [
                'category' => $category,
                'depth' => $depth,
                'parent_name' => $category->parent_id === null ? null : $names[$category->parent_id],
            ];
        }

        $rows = collect($rows);

        if ($sort !== null) {
            $rows = $rows->sortBy(
                fn (array $row): int|string => $this->sortValue($row['category'], $sort->column),
                descending: $sort->direction === 'desc',
            );
        }

        return $rows->values();
    }

    protected function sortValue(Category $category, string $column): int|string
    {
        return match ($column) {
            'slug' => $category->slug,
            'products_count' => (int) $category->products_count,
            'is_active' => $category->is_active ? 0 : 1,
            'created_at' => $category->created_at?->getTimestamp() ?? 0,
            default => mb_strtolower($category->name),
        };
    }
}
