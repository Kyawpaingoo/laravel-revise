import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

const variantClasses = {
    default: 'border-transparent bg-primary text-primary-foreground',
    secondary: 'border-transparent bg-secondary text-secondary-foreground',
    destructive: 'border-transparent bg-destructive text-destructive-foreground',
    success: 'border-transparent bg-success text-success-foreground',
    outline: 'text-foreground',
} as const;

export type BadgeProps = ComponentProps<'span'> & {
    variant?: keyof typeof variantClasses;
};

export function Badge({ className, variant = 'default', ...props }: BadgeProps) {
    return (
        <span
            data-slot="badge"
            className={cn(
                'inline-flex w-fit shrink-0 items-center justify-center gap-1 rounded-md border px-2 py-0.5 text-xs font-medium whitespace-nowrap [&>svg]:size-3',
                variantClasses[variant],
                className,
            )}
            {...props}
        />
    );
}
