import { useState } from 'react';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export type AvatarProps = ComponentProps<'span'> & {
    src?: string | null;
    name: string;
};

/**
 * Initials for a name, e.g. "Jane Doe" → "JD".
 */
export function initials(name: string): string {
    const parts = name.trim().split(/\s+/).filter(Boolean);

    return parts
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('');
}

export function Avatar({ src, name, className, ...props }: AvatarProps) {
    const [hasImageError, setHasImageError] = useState(false);
    const showImage = Boolean(src) && !hasImageError;

    return (
        <span
            data-slot="avatar"
            className={cn(
                'relative flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-full bg-muted text-xs font-medium text-muted-foreground',
                className,
            )}
            {...props}
        >
            {showImage ? (
                <img
                    src={src ?? undefined}
                    alt={name}
                    referrerPolicy="no-referrer"
                    className="aspect-square size-full object-cover"
                    onError={() => setHasImageError(true)}
                />
            ) : (
                <span aria-label={name}>{initials(name)}</span>
            )}
        </span>
    );
}
