import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode, SubmitEvent } from 'react';
import SortableHead from '@/components/admin/sortable-head';
import EmptyState from '@/components/empty-state';
import OrderStatusBadge from '@/components/order-status-badge';
import { orderStatusLabels } from '@/lib/order-status';
import { Button, buttonVariants } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Pagination } from '@/components/ui/pagination';
import { Select } from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AdminLayout from '@/layouts/admin-layout';
import { formatDateTime } from '@/lib/date';
import { sortQuery, visitSorted } from '@/lib/list-sort';
import { formatMoney } from '@/lib/money';
import { download, index, show } from '@/routes/admin/orders';
import type {
    AdminOrderListItem,
    ListSort,
    OrderStatus,
    Paginated,
} from '@/types';

type Filters = {
    search: string;
    status: OrderStatus | null;
    from: string | null;
    to: string | null;
};

export default function OrdersIndex({
    orders,
    filters,
    sort,
}: {
    orders: Paginated<AdminOrderListItem>;
    filters: Filters;
    sort: ListSort | null;
}) {
    const isFiltered =
        filters.search !== '' ||
        filters.status !== null ||
        filters.from !== null ||
        filters.to !== null;

    return (
        <>
            <Head title="Orders" />

            <div className="flex flex-col gap-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Orders
                    </h1>
                    <a
                        href={download.url({
                            query: {
                                search: filters.search || undefined,
                                status: filters.status ?? undefined,
                                from: filters.from ?? undefined,
                                to: filters.to ?? undefined,
                                ...sortQuery(sort),
                            },
                        })}
                        className={buttonVariants({ variant: 'outline' })}
                    >
                        Export Excel
                    </a>
                </div>

                {(isFiltered || orders.total > 0) && (
                    <OrderFilters
                        filters={filters}
                        sort={sort}
                        isFiltered={isFiltered}
                    />
                )}

                {orders.data.length === 0 ? (
                    <NoOrders
                        isFiltered={isFiltered}
                        hasOrders={orders.total > 0}
                    />
                ) : (
                    <OrderTable orders={orders.data} sort={sort} />
                )}

                <Pagination page={orders} showSinglePage />
            </div>
        </>
    );
}

OrdersIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function OrderFilters({
    filters,
    sort,
    isFiltered,
}: {
    filters: Filters;
    sort: ListSort | null;
    isFiltered: boolean;
}) {
    const [values, setValues] = useState(filters);

    function apply(next: Filters) {
        setValues(next);
        router.get(
            index.url({
                query: {
                    search: next.search.trim() || undefined,
                    status: next.status ?? undefined,
                    from: next.from ?? undefined,
                    to: next.to ?? undefined,
                    ...sortQuery(sort),
                },
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function submit(event: SubmitEvent) {
        event.preventDefault();
        apply(values);
    }

    return (
        <form
            role="search"
            onSubmit={submit}
            className="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_repeat(3,minmax(0,1fr))_auto]"
        >
            <div className="grid gap-2">
                <Label htmlFor="search">Order number</Label>
                <Input
                    id="search"
                    type="search"
                    value={values.search}
                    maxLength={255}
                    onChange={(event) =>
                        setValues({ ...values, search: event.target.value })
                    }
                />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="status">Status</Label>
                <Select
                    id="status"
                    value={values.status ?? ''}
                    onChange={(event) =>
                        apply({
                            ...values,
                            status: (event.target.value ||
                                null) as OrderStatus | null,
                        })
                    }
                >
                    <option value="">All statuses</option>
                    {Object.entries(orderStatusLabels).map(([value, label]) => (
                        <option key={value} value={value}>
                            {label}
                        </option>
                    ))}
                </Select>
            </div>
            <div className="grid gap-2">
                <Label htmlFor="from">Placed from</Label>
                <Input
                    id="from"
                    type="date"
                    value={values.from ?? ''}
                    max={values.to ?? undefined}
                    onChange={(event) =>
                        setValues({
                            ...values,
                            from: event.target.value || null,
                        })
                    }
                />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="to">Placed until</Label>
                <Input
                    id="to"
                    type="date"
                    value={values.to ?? ''}
                    min={values.from ?? undefined}
                    onChange={(event) =>
                        setValues({ ...values, to: event.target.value || null })
                    }
                />
            </div>
            <div className="flex gap-2">
                <Button type="submit" variant="secondary">
                    Search
                </Button>
                {isFiltered && (
                    <Link
                        href={index()}
                        className={buttonVariants({ variant: 'ghost' })}
                    >
                        Clear
                    </Link>
                )}
            </div>
        </form>
    );
}

function NoOrders({
    isFiltered,
    hasOrders,
}: {
    isFiltered: boolean;
    hasOrders: boolean;
}) {
    const outline = buttonVariants({ variant: 'outline' });

    if (hasOrders) {
        return (
            <EmptyState
                title="Nothing on this page"
                description="The list is shorter than this page number."
                action={
                    <Link href={index()} className={outline}>
                        Go to the first page
                    </Link>
                }
            />
        );
    }

    if (isFiltered) {
        return (
            <EmptyState
                title="No matching orders"
                description="Try a different search or clear the filters."
                action={
                    <Link href={index()} className={outline}>
                        Clear filters
                    </Link>
                }
            />
        );
    }

    return (
        <EmptyState
            title="No orders yet"
            description="Orders customers place will show up here."
        />
    );
}

function OrderTable({
    orders,
    sort,
}: {
    orders: AdminOrderListItem[];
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
                            column="customer_name"
                            sort={sort}
                            onSort={visitSorted}
                        >
                            Customer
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
                                {order.customer_name ?? (
                                    <span className="text-muted-foreground">
                                        Deleted customer
                                    </span>
                                )}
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
