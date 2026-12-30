import type { OrderStatus } from '@/types';

export const orderStatusLabels: Record<OrderStatus, string> = {
    pending_payment: 'Awaiting payment',
    paid: 'Paid',
    processing: 'Processing',
    shipped: 'Shipped',
    delivered: 'Delivered',
    cancelled: 'Cancelled',
    expired: 'Expired',
};
