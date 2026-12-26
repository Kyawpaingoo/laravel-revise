<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Caches what the storefront reads from the catalog.
 *
 * Every key contains a version that changes with the catalog, so one write
 * retires all entries at once. That works on cache stores without tags, and a
 * value computed just before a change can never be served after it.
 */
class CatalogCache
{
    protected const string VERSION_KEY = 'catalog:version';

    protected const int TTL_SECONDS = 3600;

    /**
     * Get the cached value, computing it when it is missing. Null is not cached.
     *
     * Only arrays and scalars survive caching; objects are not restored.
     *
     * @template TValue
     *
     * @param  Closure(): TValue  $compute
     * @return TValue
     */
    public function remember(string $key, Closure $compute): mixed
    {
        $version = Cache::rememberForever(self::VERSION_KEY, fn (): string => Str::random(16));

        return Cache::remember("catalog:{$version}:{$key}", self::TTL_SECONDS, $compute);
    }

    /**
     * Stop serving everything cached so far.
     */
    public function flush(): void
    {
        Cache::forever(self::VERSION_KEY, Str::random(16));
    }
}
