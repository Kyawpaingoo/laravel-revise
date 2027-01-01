import { Link } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import { buttonVariants } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

export type PaginationProps = ComponentProps<'nav'> & {
    page: Omit<Paginated<unknown>, 'data'>;
    /** Also show the number of rows when they all fit on one page. */
    showSinglePage?: boolean;
};

/** Previous/next navigation for a Laravel length-aware paginator. */
export function Pagination({
    page,
    showSinglePage = false,
    className,
    ...props
}: PaginationProps) {
    if (page.total === 0 || (page.last_page <= 1 && !showSinglePage)) {
        return null;
    }

    return (
        <nav
            data-slot="pagination"
            aria-label="Pagination"
            className={cn('flex items-center justify-between gap-4', className)}
            {...props}
        >
            <p className="text-sm text-muted-foreground">
                {page.from ?? 0}–{page.to ?? 0} of {page.total}
            </p>
            <div className="flex gap-2">
                <PaginationLink href={page.prev_page_url} label="Previous" />
                <PaginationLink href={page.next_page_url} label="Next" />
            </div>
        </nav>
    );
}

function PaginationLink({
    href,
    label,
}: {
    href: string | null;
    label: string;
}) {
    const className = buttonVariants({ variant: 'outline', size: 'sm' });

    if (href === null) {
        return (
            <span aria-disabled="true" className={className}>
                {label}
            </span>
        );
    }

    return (
        <Link href={href} preserveScroll className={className}>
            {label}
        </Link>
    );
}
