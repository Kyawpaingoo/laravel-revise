import type { ReactNode } from 'react';

/** Fills the place of a list that has nothing to show. */
export default function EmptyState({
    title,
    description,
    action,
}: {
    title: string;
    description: string;
    action?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center gap-4 rounded-lg border border-dashed px-4 py-12 text-center">
            <div className="grid gap-1">
                <h2 className="font-medium">{title}</h2>
                <p className="text-sm text-muted-foreground">{description}</p>
            </div>
            {action}
        </div>
    );
}
