/** The column a list is sorted by; null where used means its own order. */
export type ListSort = { column: string; direction: 'asc' | 'desc' };

/** A Laravel LengthAwarePaginator serialized to JSON. */
export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
