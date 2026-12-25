import { Link } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export default function TextLink({
    className,
    ...props
}: ComponentProps<typeof Link>) {
    return (
        <Link
            className={cn(
                'text-foreground underline decoration-border underline-offset-4 transition-colors hover:decoration-current',
                className,
            )}
            {...props}
        />
    );
}
