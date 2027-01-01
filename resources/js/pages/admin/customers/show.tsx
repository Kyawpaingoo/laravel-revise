import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import SortableHead from '@/components/admin/sortable-head';
import ConfirmDialog from '@/components/confirm-dialog';
import EmptyState from '@/components/empty-state';
import OrderStatusBadge from '@/components/order-status-badge';
import StatCard from '@/components/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button, buttonVariants } from '@/components/ui/button';
import { Pagination } from '@/components/ui/pagination';
import {
    Table,
    TableBody,
    TableCell,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AdminLayout from '@/layouts/admin-layout';
import { formatDateTime } from '@/lib/date';
import { visitSorted } from '@/lib/list-sort';
import { formatMoney } from '@/lib/money';
import { destroy, index, restore, show } from '@/routes/admin/customers';
import { show as showOrder } from '@/routes/admin/orders';
import type {
    CustomerDetail,
    CustomerOrderListItem,
    ListSort,
    Paginated,
} from '@/types';

export default function CustomerShow({
    customer,
    orders,
    sort,
}: {
    customer: CustomerDetail;
    orders: Paginated<CustomerOrderListItem>;
    sort: ListSort | null;
}) {
    return (
        <>
            <Head title={customer.name} />

            <Link
                href={index()}
                className="mb-4 inline-block text-sm text-muted-foreground hover:text-foreground"
            >
                ← Customers
            </Link>

            <div className="mb-6 flex flex-wrap items-start justify-between gap-4">
                <div className="grid min-w-0 gap-1">
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-2xl font-semibold tracking-tight break-words">
                            {customer.name}
                        </h1>
                        <Badge
                            variant={
                                customer.is_active ? 'success' : 'secondary'
                            }
                        >
                            {customer.is_active ? 'Active' : 'Deactivated'}
                        </Badge>
                    </div>
                    <p className="text-sm break-all text-muted-foreground">
                        {customer.email}
                        {!customer.is_verified && ' (not verified)'}
                    </p>
                </div>
                <AccountAction customer={customer} />
            </div>

            <div className="mb-8 grid gap-4 sm:grid-cols-3">
                <StatCard
                    label="Lifetime spend"
                    value={formatMoney(customer.spent_cents)}
                    hint="Paid orders that were not cancelled"
                />
                <StatCard
                    label="Paid orders"
                    value={String(customer.sales_count)}
                />
                <StatCard
                    label="Registered"
                    value={
                        customer.registered_at
                            ? formatDateTime(customer.registered_at)
                            : 'Unknown'
                    }
                />
            </div>

            <section className="flex flex-col gap-4">
                <h2 className="text-lg font-semibold">Orders</h2>
                {orders.data.length === 0 ? (
                    <NoOrders
                        customerId={customer.id}
                        hasOrders={orders.total > 0}
                    />
                ) : (
                    <OrderHistory orders={orders.data} sort={sort} />
                )}
                <Pagination page={orders} showSinglePage />
            </section>
        </>
    );
}

CustomerShow.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function AccountAction({ customer }: { customer: CustomerDetail }) {
    const [isConfirming, setIsConfirming] = useState(false);
    const [isSaving, setIsSaving] = useState(false);

    const options = {
        preserveScroll: true,
        onStart: () => setIsSaving(true),
        onFinish: () => {
            setIsSaving(false);
            setIsConfirming(false);
        },
    };

    if (!customer.is_active) {
        return (
            <Button
                variant="outline"
                disabled={isSaving}
                onClick={() =>
                    router.post(restore.url(customer.id), {}, options)
                }
            >
                Reactivate
            </Button>
        );
    }

    return (
        <>
            <Button variant="outline" onClick={() => setIsConfirming(true)}>
                Deactivate
            </Button>
            <ConfirmDialog
                open={isConfirming}
                onOpenChange={setIsConfirming}
                onConfirm={() =>
                    router.delete(destroy.url(customer.id), options)
                }
                processing={isSaving}
                title={`Deactivate ${customer.name}?`}
                description="They are logged out and cannot log in until you reactivate them. Their orders are kept."
                confirmLabel="Deactivate"
            />
        </>
    );
}

function NoOrders({
    customerId,
    hasOrders,
}: {
    customerId: number;
    hasOrders: boolean;
}) {
    if (hasOrders) {
        return (
            <EmptyState
                title="Nothing on this page"
                description="The list is shorter than this page number."
                action={
                    <Link
                        href={show(customerId)}
                        className={buttonVariants({ variant: 'outline' })}
                    >
                        Go to the first page
                    </Link>
                }
            />
        );
    }

    return (
        <EmptyState
            title="No orders yet"
            description="This customer has not placed an order."
        />
    );
}

function OrderHistory({
    orders,
    sort,
}: {
    orders: CustomerOrderListItem[];
    sort: ListSort | null;
}) {
    return (
        <div className="rounded-lg border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <SortableHead
                            column="number"
                            sort={sort}
                            onSort={visitSorted}
                        >
                            Order
                        </SortableHead>
                        <SortableHead
                            column="placed_at"
                            sort={sort}
                            onSort={visitSorted}
                        >
                            Placed
                        </SortableHead>
                        <SortableHead
                            column="status"
                            sort={sort}
                            onSort={visitSorted}
                        >
                            Status
                        </SortableHead>
                        <SortableHead
                            column="units_count"
                            sort={sort}
                            onSort={visitSorted}
                            className="text-right"
                        >
                            Items
                        </SortableHead>
                        <SortableHead
                            column="total_cents"
                            sort={sort}
                            onSort={visitSorted}
                            className="text-right"
                        >
                            Total
                        </SortableHead>
                        <SortableHead
                            column="created_at"
                            sort={sort}
                            onSort={visitSorted}
                        >
                            Created at
                        </SortableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {orders.map((order) => (
                        <TableRow key={order.number}>
                            <TableCell className="whitespace-nowrap">
                                <Link
                                    href={showOrder(order.number)}
                                    className="font-medium hover:underline"
                                >
                                    {order.number}
                                </Link>
                            </TableCell>
                            <TableCell className="whitespace-nowrap">
                                {formatDateTime(order.placed_at)}
                            </TableCell>
                            <TableCell>
                                <OrderStatusBadge status={order.status} />
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
                                {order.units_count}
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
                                {formatMoney(order.total_cents)}
                            </TableCell>
                            <TableCell className="whitespace-nowrap">
                                {order.created_at &&
                                    formatDateTime(order.created_at)}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </div>
    );
}
