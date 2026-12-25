import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

const variantClasses = {
    default: 'bg-primary text-primary-foreground shadow-xs hover:bg-primary/90',
    destructive:
        'bg-destructive text-destructive-foreground shadow-xs hover:bg-destructive/90 focus-visible:ring-destructive/30',
    outline:
        'border border-input bg-background shadow-xs hover:bg-accent hover:text-accent-foreground',
    secondary:
        'bg-secondary text-secondary-foreground shadow-xs hover:bg-secondary/80',
    ghost: 'hover:bg-accent hover:text-accent-foreground',
    link: 'text-primary underline-offset-4 hover:underline',
} as const;

const sizeClasses = {
    default: 'h-9 px-4 py-2 has-[>svg]:px-3',
    sm: 'h-8 gap-1.5 rounded-md px-3 has-[>svg]:px-2.5',
    lg: 'h-10 rounded-md px-6 has-[>svg]:px-4',
    icon: 'size-9',
} as const;

export type ButtonVariant = keyof typeof variantClasses;
export type ButtonSize = keyof typeof sizeClasses;

export type ButtonVariantOptions = {
    variant?: ButtonVariant;
    size?: ButtonSize;
    className?: string;
};

/**
 * Class names for a button-looking element, so links (e.g. Inertia <Link>)
 * can share the button styles.
 */
export function buttonVariants({
    variant = 'default',
    size = 'default',
    className,
}: ButtonVariantOptions = {}): string {
    return cn(
        'inline-flex shrink-0 items-center justify-center gap-2 rounded-md text-sm font-medium whitespace-nowrap transition-[color,box-shadow] outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:pointer-events-none disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*="size-"])]:size-4',
        variantClasses[variant],
        sizeClasses[size],
        className,
    );
}

export type ButtonProps = ComponentProps<'button'> &
    Omit<ButtonVariantOptions, 'className'>;

export function Button({
    className,
    variant,
    size,
    type = 'button',
    ...props
}: ButtonProps) {
    return (
        <button
            data-slot="button"
            type={type}
            className={buttonVariants({ variant, size, className })}
            {...props}
        />
    );
}
