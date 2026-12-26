import { cn } from '@/lib/utils';

export default function AppLogo({
    name,
    compact = false,
    className,
}: {
    name: string;
    /** Show only the icon on small screens. */
    compact?: boolean;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'flex items-center gap-2 font-semibold tracking-tight',
                className,
            )}
        >
            <span className="flex size-8 items-center justify-center rounded-md bg-primary text-primary-foreground">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    className="size-4"
                    aria-hidden="true"
                >
                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" />
                    <path d="M3 6h18" />
                    <path d="M16 10a4 4 0 0 1-8 0" />
                </svg>
            </span>
            <span className={cn(compact && 'max-sm:hidden')}>{name}</span>
        </span>
    );
}
