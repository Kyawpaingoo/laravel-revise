import { router } from '@inertiajs/react';
import type { ListSort } from '@/types';

/** The sort after choosing a column: ascending, descending, then none. */
export function nextSort(
    sort: ListSort | null,
    column: string,
): ListSort | null {
    if (sort?.column !== column) {
        return { column, direction: 'asc' };
    }

    return sort.direction === 'asc' ? { column, direction: 'desc' } : null;
}

/** The query parameters that keep a list sorted. */
export function sortQuery(sort: ListSort | null) {
    return { sort: sort?.column, direction: sort?.direction };
}

/** Reload the current list sorted by the server, from its first page. */
export function visitSorted(sort: ListSort | null) {
    const url = new URL(window.location.href);

    for (const name of ['page', 'sort', 'direction']) {
        url.searchParams.delete(name);
    }

    if (sort) {
        url.searchParams.set('sort', sort.column);
        url.searchParams.set('direction', sort.direction);
    }

    router.get(
        url.pathname + url.search,
        {},
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

/** Sort rows that are all in the browser; empty values come last. */
export function sortRows<Row>(
    rows: Row[],
    sort: ListSort | null,
    valueOf: (row: Row, column: string) => string | number | boolean | null,
): Row[] {
    if (sort === null) {
        return rows;
    }

    const sign = sort.direction === 'asc' ? 1 : -1;

    return [...rows].sort((rowA, rowB) => {
        const a = valueOf(rowA, sort.column);
        const b = valueOf(rowB, sort.column);

        if (a === null || b === null) {
            return Number(a === null) - Number(b === null);
        }

        if (typeof a === 'string' && typeof b === 'string') {
            return sign * a.localeCompare(b, 'en', { numeric: true });
        }

        return sign * (Number(a) - Number(b));
    });
}
