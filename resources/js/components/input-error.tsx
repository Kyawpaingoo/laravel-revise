import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export default function InputError({
    message,
    className,
    ...props
}: ComponentProps<'p'> & { message?: string }) {
    if (!message) {
        return null;
    }

    return (
        <p
            role="alert"
            className={cn('text-sm text-destructive', className)}
            {...props}
        >
            {message}
        </p>
    );
}
