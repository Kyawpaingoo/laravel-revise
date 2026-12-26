import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

/** A native select, so it stays accessible and works inside plain forms. */
export function Select({ className, ...props }: ComponentProps<'select'>) {
    return (
        <select
            data-slot="select"
            className={cn(
                'flex h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none disabled:cursor-not-allowed disabled:opacity-50 md:text-sm',
                'focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
                'aria-invalid:border-destructive aria-invalid:ring-destructive/20',
                className,
            )}
            {...props}
        />
    );
}
