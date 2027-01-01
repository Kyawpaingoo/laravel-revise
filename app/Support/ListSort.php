<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The column a list is sorted by, as chosen in the query string.
 */
final readonly class ListSort
{
    /**
     * @param  'asc'|'desc'  $direction
     */
    public function __construct(public string $column, public string $direction = 'asc') {}

    /**
     * Read the sort from the query string, or return null for the list's own
     * order. Like filters, unusable values are ignored rather than rejected.
     *
     * @param  list<string>  $columns  The columns the list can be sorted by.
     */
    public static function fromRequest(Request $request, array $columns): ?self
    {
        $column = $request->query('sort');

        if (! is_string($column) || ! in_array($column, $columns, true)) {
            return null;
        }

        return new self($column, $request->query('direction') === 'desc' ? 'desc' : 'asc');
    }
}
