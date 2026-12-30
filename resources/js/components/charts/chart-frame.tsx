import { Suspense } from 'react';
import type { ReactNode } from 'react';
import { Skeleton } from '@/components/ui/skeleton';

/** Shown while the chart's data or code is loading. */
export function ChartSkeleton({ height }: { height: number }) {
    return (
        <div role="status">
            <Skeleton style={{ height }} />
            <span className="sr-only">Loading chart</span>
        </div>
    );
}

/** Reserves the chart's space while it loads or when it has no data. */
export default function ChartFrame({
    height,
    isEmpty,
    emptyMessage,
    children,
}: {
    height: number;
    isEmpty: boolean;
    emptyMessage: string;
    children: ReactNode;
}) {
    if (isEmpty) {
        return (
            <div
                style={{ height }}
                className="flex items-center justify-center rounded-md border border-dashed text-sm text-muted-foreground"
            >
                {emptyMessage}
            </div>
        );
    }

    return (
        <Suspense fallback={<ChartSkeleton height={height} />}>
            {children}
        </Suspense>
    );
}
