<?php

namespace App\Observers;

use App\Services\ReportCache;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

/**
 * Refreshes the cached sales figures when an order changes.
 */
class OrderObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(protected ReportCache $cache) {}

    /**
     * Handle an order being created or updated.
     */
    public function saved(): void
    {
        $this->cache->flush();
    }

    /**
     * Handle an order being deleted.
     */
    public function deleted(): void
    {
        $this->cache->flush();
    }
}
