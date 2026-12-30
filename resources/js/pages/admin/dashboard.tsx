import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import RevenueChart from '@/components/charts/revenue-chart';
import OrderStatusBadge from '@/components/order-status-badge';
import StatCard from '@/components/stat-card';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AdminLayout from '@/layouts/admin-layout';
import { formatDateTime } from '@/lib/date';
import { formatMoney } from '@/lib/money';
import { index as ordersIndex, show as showOrder } from '@/routes/admin/orders';
import { edit as editProduct } from '@/routes/admin/products';
import { show as salesReport } from '@/routes/admin/sales-report';
import type {
    AdminOrderListItem,
    LowStockSku,
    SalesDay,
    SalesTotals,
} from '@/types';

type LatestOrder = Omit<AdminOrderListItem, 'units_count'>;

export default function Dashboard({
    sales,
    latestOrders,
    lowStockSkus,
    salesByDay,
}: {
    sales: { today: SalesTotals; month: SalesTotals };
    latestOrders: LatestOrder[];
    lowStockSkus: LowStockSku[];
    /** Loaded after the page. */
    salesByDay?: SalesDay[];
}) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Admin dashboard" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Dashboard
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Welcome back, {auth.user?.name}.
                    </p>
                </div>

                <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <StatCard
                        label="Revenue today"
                        value={formatMoney(sales.today.revenue_cents)}
                    />
                    <StatCard
                        label="Orders today"
                        value={String(sales.today.orders_count)}
                    />
                    <StatCard
                        label="Revenue this month"
                        value={formatMoney(sales.month.revenue_cents)}
                    />
                    <StatCard
                        label="Orders this month"
                        value={String(sales.month.orders_count)}
                    />
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Revenue, last 30 days</CardTitle>
                        <CardDescription>
                            <Link
                                href={salesReport()}
                                className="underline underline-offset-4 hover:text-foreground"
                            >
                                Open the sales report
                            </Link>
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <RevenueChart days={salesByDay} />
                    </CardContent>
                </Card>

                <div className="grid items-start gap-6 lg:grid-cols-2">
                    <LatestOrders orders={latestOrders} />
                    <LowStock skus={lowStockSkus} />
                </div>
            </div>
        </>
    );
}

Dashboard.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function LatestOrders({ orders }: { orders: LatestOrder[] }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Latest orders</CardTitle>
                <CardDescription>
                    <Link
                        href={ordersIndex()}
                        className="underline underline-offset-4 hover:text-foreground"
                    >
                        View all orders
                    </Link>
                </CardDescription>
            </CardHeader>
            <CardContent>
                {orders.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No orders yet.
                    </p>
                ) : (
                    <ul className="divide-y text-sm">
                        {orders.map((order) => (
                            <li
                                key={order.number}
                                className="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0"
                            >
                                <div className="grid min-w-0 gap-1">
                                    <Link
                                        href={showOrder(order.number)}
                                        className="font-medium hover:underline"
                                    >
                                        {order.number}
                                    </Link>
                                    <p className="truncate text-muted-foreground">
                                        {order.customer_name ??
                                            'Deleted customer'}
                                        {' · '}
                                        {formatDateTime(order.placed_at)}
                                    </p>
                                </div>
                                <div className="grid justify-items-end gap-1">
                                    <span className="tabular-nums">
                                        {formatMoney(order.total_cents)}
                                    </span>
                                    <OrderStatusBadge status={order.status} />
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

function LowStock({ skus }: { skus: LowStockSku[] }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Low stock</CardTitle>
                <CardDescription>
                    Products for sale that are about to run out.
                </CardDescription>
            </CardHeader>
            <CardContent>
                {skus.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Everything is in stock.
                    </p>
                ) : (
                    <ul className="divide-y text-sm">
                        {skus.map((sku) => (
                            <li
                                key={sku.id}
                                className="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0"
                            >
                                <div className="grid min-w-0 gap-1">
                                    <Link
                                        href={editProduct(sku.product_id)}
                                        className="font-medium break-words hover:underline"
                                    >
                                        {sku.product_name}
                                    </Link>
                                    <p className="break-all text-muted-foreground">
                                        {sku.code}
                                    </p>
                                </div>
                                <Badge
                                    variant={
                                        sku.stock === 0
                                            ? 'destructive'
                                            : 'secondary'
                                    }
                                >
                                    {sku.stock === 0
                                        ? 'Out of stock'
                                        : `${sku.stock} left`}
                                </Badge>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
