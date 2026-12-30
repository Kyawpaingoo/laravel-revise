<?php

namespace App\Http\Requests\Concerns;

use App\Support\DateRange;
use Carbon\CarbonImmutable;

/**
 * Reads list filters from the query string. Unusable values are ignored rather
 * than rejected, so an outdated or mistyped link still shows a list.
 */
trait ReadsFilters
{
    /**
     * Get the search text, or an empty string when there is none.
     */
    public function search(): string
    {
        // PostgreSQL rejects null bytes and invalid UTF-8 with an error.
        return mb_substr(trim(str_replace("\0", '', mb_scrub($this->filter('search')))), 0, 255);
    }

    /**
     * Get a day in the store's time zone, or null when it is missing or invalid.
     */
    protected function day(string $key): ?CarbonImmutable
    {
        return DateRange::parseDay($this->filter($key));
    }

    protected function filter(string $key): string
    {
        $value = $this->query($key);

        return is_string($value) ? $value : '';
    }
}
