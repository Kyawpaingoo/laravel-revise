<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * A group of cached values that are all retired by one write.
 *
 * Every key contains a version that changes with the data, which works on cache
 * stores without tags. A value computed just before a change can never be
 * served after it.
 */
abstract class VersionedCache
{
    protected const int TTL_SECONDS = 3600;

    /**
     * Get the prefix that keeps this group's keys apart from other groups.
     */
    abstract protected function prefix(): string;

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
        $version = Cache::rememberForever($this->versionKey(), fn (): string => Str::random(16));

        return Cache::remember("{$this->prefix()}:{$version}:{$key}", self::TTL_SECONDS, $compute);
    }

    /**
     * Stop serving everything cached so far.
     */
    public function flush(): void
    {
        Cache::forever($this->versionKey(), Str::random(16));
    }

    protected function versionKey(): string
    {
        return $this->prefix().':version';
    }
}
