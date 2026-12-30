<?php

namespace App\Services;

/**
 * Caches what the storefront reads from the catalog.
 */
class CatalogCache extends VersionedCache
{
    protected function prefix(): string
    {
        return 'catalog';
    }
}
