import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode, SubmitEvent } from 'react';
import SortableHead from '@/components/admin/sortable-head';
import EmptyState from '@/components/empty-state';
import { Badge } from '@/components/ui/badge';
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
import { download, index, show } from '@/routes/admin/customers';
import type { CustomerListItem, ListSort, Paginated } from '@/types';

type Filters = {
    search: string;
    status: 'active' | 'deactivated' | null;
};

export default function CustomersIndex({
    customers,
    filters,
    sort,
}: {
    customers: Paginated<CustomerListItem>;
    filters: Filters;
    sort: ListSort | null;
}) {
    const isFiltered = filters.search !== '' || filters.status !== null;

    return (
        <>
            <Head title="Customers" />

            <div className="flex flex-col gap-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Customers
                    </h1>
                    <a
                        href={download.url({
                            query: {
                                search: filters.search || undefined,
                                status: filters.status ?? undefined,
                                ...sortQuery(sort),
                            },
                        })}
                        className={buttonVariants({ variant: 'outline' })}
                    >
                        Export Excel
                    </a>
                </div>

                {(isFiltered || customers.total > 0) && (
                    <CustomerFilters
                        sort={sort}
                        filters={filters}
                        isFiltered={isFiltered}
                    />
                )}

                {customers.data.length === 0 ? (
                    <NoCustomers
                        isFiltered={isFiltered}
                        hasCustomers={customers.total > 0}
                    />
                ) : (
                    <CustomerTable customers={customers.data} sort={sort} />
                )}

                <Pagination page={customers} showSinglePage />
            </div>
        </>
    );
}

CustomersIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function CustomerFilters({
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
            className="grid items-end gap-3 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_auto]"
        >
            <div className="grid gap-2">
                <Label htmlFor="search">Search</Label>
                <Input
                    id="search"
                    type="search"
                    value={values.search}
                    maxLength={255}
                    placeholder="Name or email"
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
                                null) as Filters['status'],
                        })
                    }
                >
                    <option value="">All customers</option>
                    <option value="active">Active</option>
                    <option value="deactivated">Deactivated</option>
                </Select>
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

function NoCustomers({
    isFiltered,
    hasCustomers,
}: {
    isFiltered: boolean;
    hasCustomers: boolean;
}) {
    const outline = buttonVariants({ variant: 'outline' });

    if (hasCustomers) {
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
                title="No matching customers"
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
            title="No customers yet"
            description="People who register will show up here."
        />
    );
}

function CustomerTable({
    customers,
    sort,
}: {
    customers: CustomerListItem[];
    sort: ListSort | null;
}) {
    return (
        <div className="rounded-lg border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <SortableHead
                            column="name"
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
                            column="registered_at"
                            sort={sort}
                            onSort={visitSorted}
                        >
                            Created at
                        </SortableHead>
                        <SortableHead
                            column="sales_count"
                            sort={sort}
                            onSort={visitSorted}
                            className="text-right"
                        >
                            Orders
                        </SortableHead>
                        <SortableHead
                            column="spent_cents"
                            sort={sort}
                            onSort={visitSorted}
                            className="text-right"
                        >
                            Spent
                        </SortableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {customers.map((customer) => (
                        <TableRow key={customer.id}>
                            <TableCell>
                                <Link
                                    href={show(customer.id)}
                                    className="font-medium break-words hover:underline"
                                >
                                    {customer.name}
                                </Link>
                                <p className="text-xs break-all text-muted-foreground">
                                    {customer.email}
                                </p>
                            </TableCell>
                            <TableCell>
                                <Badge
                                    variant={
                                        customer.is_active
                                            ? 'success'
                                            : 'secondary'
                                    }
                                >
                                    {customer.is_active
                                        ? 'Active'
                                        : 'Deactivated'}
                                </Badge>
                            </TableCell>
                            <TableCell className="whitespace-nowrap">
                                {customer.registered_at &&
                                    formatDateTime(customer.registered_at)}
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
                                {customer.sales_count}
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
                                {formatMoney(customer.spent_cents)}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </div>
    );
}
