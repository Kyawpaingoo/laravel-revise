import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export function Spinner({ className, ...props }: ComponentProps<'svg'>) {
    return (
        <svg
            data-slot="spinner"
            role="status"
            aria-label="Loading"
            viewBox="0 0 24 24"
            fill="none"
            className={cn('size-4 animate-spin', className)}
            {...props}
        >
            <circle
                cx="12"
                cy="12"
                r="10"
                stroke="currentColor"
                strokeWidth="4"
                className="opacity-25"
            />
            <path
                fill="currentColor"
                d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"
                className="opacity-75"
            />
        </svg>
    );
}
