import { Badge } from '@/components/ui/badge';
import type { BadgeProps } from '@/components/ui/badge';
import { orderStatusLabels } from '@/lib/order-status';
import type { OrderStatus } from '@/types';

const variants: Record<OrderStatus, BadgeProps['variant']> = {
    pending_payment: 'secondary',
    paid: 'success',
    processing: 'success',
    shipped: 'success',
    delivered: 'success',
    cancelled: 'destructive',
    expired: 'outline',
};

export default function OrderStatusBadge({ status }: { status: OrderStatus }) {
    return (
        <Badge variant={variants[status]}>{orderStatusLabels[status]}</Badge>
    );
}
