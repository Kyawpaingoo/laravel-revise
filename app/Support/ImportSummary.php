<?php

namespace App\Support;

class ImportSummary
{
    protected const int MAX_NAMED = 10;

    /**
     * Describe what an import did, naming the first records it skipped.
     *
     * @param  list<string>  $skipped
     */
    public static function describe(string $created, array $skipped): string
    {
        if ($skipped === []) {
            return $created;
        }

        $names = implode(', ', array_slice($skipped, 0, self::MAX_NAMED));
        $more = count($skipped) - self::MAX_NAMED;

        return $created.' '.__('Skipped :count that already exist: :names.', [
            'count' => count($skipped),
            'names' => $more > 0 ? __(':names and :count more', ['names' => $names, 'count' => $more]) : $names,
        ]);
    }
}
