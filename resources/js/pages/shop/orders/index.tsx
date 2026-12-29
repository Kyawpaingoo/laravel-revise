import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import OrderStatusBadge from '@/components/shop/order-status-badge';
import { buttonVariants } from '@/components/ui/button';
import { Pagination } from '@/components/ui/pagination';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import ShopLayout from '@/layouts/shop-layout';
import { formatDateTime } from '@/lib/date';
import { formatMoney } from '@/lib/money';
import { index, show } from '@/routes/orders';
import { index as productsIndex } from '@/routes/products';
import type { OrderListItem, Paginated } from '@/types';

export default function OrdersIndex({
    orders,
}: {
    orders: Paginated<OrderListItem>;
}) {
    return (
        <>
            <Head title="My orders" />

            <div className="flex flex-col gap-6">
                <h1 className="text-2xl font-semibold tracking-tight">
                    My orders
                </h1>

                {orders.data.length === 0 ? (
                    <EmptyState hasOrders={orders.total > 0} />
                ) : (
                    <div className="rounded-lg border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Order</TableHead>
                                    <TableHead>Placed</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead className="text-right">
                                        Items
                                    </TableHead>
                                    <TableHead className="text-right">
                                        Total
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {orders.data.map((order) => (
                                    <TableRow key={order.number}>
                                        <TableCell className="whitespace-nowrap">
                                            <Link
                                                href={show(order.number)}
                                                className="font-medium hover:underline"
                                            >
                                                {order.number}
                                            </Link>
                                        </TableCell>
                                        <TableCell className="whitespace-nowrap">
                                            {formatDateTime(order.placed_at)}
                                        </TableCell>
                                        <TableCell>
                                            <OrderStatusBadge
                                                status={order.status}
                                            />
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {order.units_count}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {formatMoney(order.total_cents)}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                )}

                <Pagination page={orders} />
            </div>
        </>
    );
}

OrdersIndex.layout = (page: ReactNode) => <ShopLayout>{page}</ShopLayout>;

function EmptyState({ hasOrders }: { hasOrders: boolean }) {
    return (
        <div className="flex flex-col items-center gap-4 rounded-lg border border-dashed px-4 py-12 text-center">
            <div className="grid gap-1">
                <h2 className="font-medium">
                    {hasOrders ? 'Nothing on this page' : 'No orders yet'}
                </h2>
                <p className="text-sm text-muted-foreground">
                    {hasOrders
                        ? 'The list is shorter than this page number.'
                        : 'Orders you place will show up here.'}
                </p>
            </div>
            <Link
                href={hasOrders ? index() : productsIndex()}
                className={buttonVariants({ variant: 'outline' })}
            >
                {hasOrders ? 'Go to the first page' : 'Browse products'}
            </Link>
        </div>
    );
}
