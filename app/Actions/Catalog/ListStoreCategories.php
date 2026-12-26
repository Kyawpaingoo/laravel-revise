<?php

namespace App\Actions\Catalog;

use App\Services\CatalogCache;

/**
 * @phpstan-type StoreCategory array{id: int, parent_id: int|null, name: string, slug: string, depth: int}
 */
class ListStoreCategories
{
    public function __construct(
        protected CatalogCache $cache,
        protected ListCategoryTree $listCategoryTree,
    ) {}

    /**
     * List the categories customers can see, in tree order.
     *
     * An inactive category also hides everything nested under it.
     *
     * @return list<StoreCategory>
     */
    public function handle(): array
    {
        return $this->cache->remember('categories:tree', function (): array {
            $visible = [];

            foreach ($this->listCategoryTree->handle() as ['category' => $category, 'depth' => $depth]) {
                $isParentVisible = $category->parent_id === null || isset($visible[$category->parent_id]);

                if ($category->is_active && $isParentVisible) {
                    $visible[$category->id] = [
                        'id' => $category->id,
                        'parent_id' => $category->parent_id,
                        'name' => $category->name,
                        'slug' => $category->slug,
                        'depth' => $depth,
                    ];
                }
            }

            return array_values($visible);
        });
    }
}
