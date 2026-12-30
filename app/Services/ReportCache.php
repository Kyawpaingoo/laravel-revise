<?php

namespace App\Services;

/**
 * Caches the sales figures aggregated from orders.
 */
class ReportCache extends VersionedCache
{
    protected function prefix(): string
    {
        return 'reports';
    }
}
