<?php

namespace App\Observers;

use App\Services\CatalogCache;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

/**
 * Refreshes the storefront's cached catalog when any part of it changes.
 */
class CatalogObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(protected CatalogCache $cache) {}

    /**
     * Handle a catalog model being created, updated or restored.
     */
    public function saved(): void
    {
        $this->cache->flush();
    }

    /**
     * Handle a catalog model being deleted.
     */
    public function deleted(): void
    {
        $this->cache->flush();
    }
}
