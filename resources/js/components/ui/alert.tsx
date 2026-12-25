import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

const variantClasses = {
    default: 'bg-card text-card-foreground',
    destructive:
        'border-destructive/40 bg-card text-destructive *:data-[slot=alert-description]:text-destructive/90',
    success:
        'border-success/40 bg-card text-success *:data-[slot=alert-description]:text-success/90',
} as const;

export type AlertProps = ComponentProps<'div'> & {
    variant?: keyof typeof variantClasses;
};

export function Alert({ className, variant = 'default', ...props }: AlertProps) {
    return (
        <div
            data-slot="alert"
            role={variant === 'destructive' ? 'alert' : 'status'}
            className={cn(
                'relative grid w-full gap-0.5 rounded-lg border px-4 py-3 text-sm',
                variantClasses[variant],
                className,
            )}
            {...props}
        />
    );
}

export function AlertTitle({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            data-slot="alert-title"
            className={cn('font-medium tracking-tight', className)}
            {...props}
        />
    );
}

export function AlertDescription({
    className,
    ...props
}: ComponentProps<'div'>) {
    return (
        <div
            data-slot="alert-description"
            className={cn('text-sm text-muted-foreground', className)}
            {...props}
        />
    );
}
