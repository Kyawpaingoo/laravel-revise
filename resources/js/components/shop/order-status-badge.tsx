import type { ComponentProps } from 'react';
import { Badge } from '@/components/ui/badge';
import type { OrderStatus } from '@/types';

const statuses: Record<
    OrderStatus,
    { label: string; variant: ComponentProps<typeof Badge>['variant'] }
> = {
    pending_payment: { label: 'Awaiting payment', variant: 'secondary' },
    paid: { label: 'Paid', variant: 'success' },
    processing: { label: 'Processing', variant: 'success' },
    shipped: { label: 'Shipped', variant: 'success' },
    delivered: { label: 'Delivered', variant: 'success' },
    cancelled: { label: 'Cancelled', variant: 'destructive' },
    expired: { label: 'Expired', variant: 'outline' },
};

export default function OrderStatusBadge({ status }: { status: OrderStatus }) {
    const { label, variant } = statuses[status];

    return <Badge variant={variant}>{label}</Badge>;
}
