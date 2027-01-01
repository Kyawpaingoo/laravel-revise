import type { ComponentProps } from 'react';
import { TableHead } from '@/components/ui/table';
import { nextSort } from '@/lib/list-sort';
import { cn } from '@/lib/utils';
import type { ListSort } from '@/types';

/** A column heading that sorts the table when it is clicked. */
export default function SortableHead({
    column,
    sort,
    onSort,
    children,
    ...props
}: ComponentProps<typeof TableHead> & {
    column: string;
    sort: ListSort | null;
    onSort: (sort: ListSort | null) => void;
}) {
    const direction = sort?.column === column ? sort.direction : null;

    return (
        <TableHead
            aria-sort={
                direction === null
                    ? undefined
                    : direction === 'asc'
                      ? 'ascending'
                      : 'descending'
            }
            {...props}
        >
            <button
                type="button"
                onClick={() => onSort(nextSort(sort, column))}
                className={cn(
                    'inline-flex cursor-pointer items-center gap-1 rounded-sm outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring',
                    direction !== null && 'text-foreground',
                )}
            >
                {children}
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    aria-hidden="true"
                    className="size-3.5 shrink-0"
                >
                    <path
                        d="m7 9 5-5 5 5"
                        className={cn(direction !== 'asc' && 'opacity-30')}
                    />
                    <path
                        d="m7 15 5 5 5-5"
                        className={cn(direction !== 'desc' && 'opacity-30')}
                    />
                </svg>
            </button>
        </TableHead>
    );
}
