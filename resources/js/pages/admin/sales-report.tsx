import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode, SubmitEvent } from 'react';
import SortableHead from '@/components/admin/sortable-head';
import RevenueChart from '@/components/charts/revenue-chart';
import TopProductsChart from '@/components/charts/top-products-chart';
import StatCard from '@/components/stat-card';
import { Button, buttonVariants } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Skeleton } from '@/components/ui/skeleton';
import {
    Table,
    TableBody,
    TableCell,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AdminLayout from '@/layouts/admin-layout';
import { formatDay } from '@/lib/date';
import { sortRows } from '@/lib/list-sort';
import { formatMoney } from '@/lib/money';
import {
    days as exportDays,
    show,
    skus as exportSkus,
    workbook as exportWorkbook,
} from '@/routes/admin/sales-report';
import type {
    ListSort,
    SalesDay,
    SalesReport,
    TopProduct,
    TopSku,
} from '@/types';

type Filters = { from: string; to: string };

/** The report props are loaded after the page. */
export default function SalesReportPage({
    filters,
    today,
    report,
    topProducts,
    topSkus,
}: {
    filters: Filters;
    today: string;
    report?: SalesReport;
    topProducts?: TopProduct[];
    topSkus?: TopSku[];
}) {
    return (
        <>
            <Head title="Sales report" />

            <div className="flex flex-col gap-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Sales report
                    </h1>
                    <div className="flex flex-wrap gap-2">
                        <a
                            href={exportWorkbook.url({ query: filters })}
                            className={buttonVariants({ variant: 'outline' })}
                        >
                            Export Excel
                        </a>
                        <a
                            href={exportDays.url({ query: filters })}
                            className={buttonVariants({ variant: 'outline' })}
                        >
                            Export days (CSV)
                        </a>
                        <a
                            href={exportSkus.url({ query: filters })}
                            className={buttonVariants({ variant: 'outline' })}
                        >
                            Export SKUs (CSV)
                        </a>
                    </div>
                </div>

                <RangeForm
                    key={`${filters.from}:${filters.to}`}
                    filters={filters}
                    today={today}
                />

                <div className="grid gap-4 sm:grid-cols-3">
                    {report ? (
                        <>
                            <StatCard
                                label="Revenue"
                                value={formatMoney(report.revenue_cents)}
                            />
                            <StatCard
                                label="Orders"
                                value={String(report.orders_count)}
                            />
                            <StatCard
                                label="Average order"
                                value={formatMoney(report.average_order_cents)}
                            />
                        </>
                    ) : (
                        <>
                            <Skeleton className="h-24" />
                            <Skeleton className="h-24" />
                            <Skeleton className="h-24" />
                        </>
                    )}
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Revenue by day</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <RevenueChart days={report?.days} />
                        {report && report.orders_count > 0 && (
                            <DaysTable days={report.days} />
                        )}
                    </CardContent>
                </Card>

                <div className="grid items-start gap-6 xl:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Top products by revenue</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <TopProductsChart products={topProducts} />
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Top SKUs by revenue</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <TopSkusTable skus={topSkus} />
                        </CardContent>
                    </Card>
                </div>

                <p className="text-sm text-muted-foreground">
                    Orders count on the day they were placed. Unpaid, expired
                    and cancelled orders are not included.
                </p>
            </div>
        </>
    );
}

SalesReportPage.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function RangeForm({ filters, today }: { filters: Filters; today: string }) {
    const [values, setValues] = useState(filters);

    function submit(event: SubmitEvent) {
        event.preventDefault();
        router.get(show.url({ query: values }), {}, { preserveScroll: true });
    }

    return (
        <form onSubmit={submit} className="flex flex-wrap items-end gap-3">
            <div className="grid gap-2">
                <Label htmlFor="from">From</Label>
                <Input
                    id="from"
                    type="date"
                    required
                    max={values.to}
                    value={values.from}
                    onChange={(event) =>
                        setValues({ ...values, from: event.target.value })
                    }
                />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="to">To</Label>
                <Input
                    id="to"
                    type="date"
                    required
                    max={today}
                    value={values.to}
                    onChange={(event) =>
                        setValues({ ...values, to: event.target.value })
                    }
                />
            </div>
            <Button type="submit" variant="secondary">
                Show
            </Button>
            <p className="w-full text-xs text-muted-foreground">
                A report covers at most one year.
            </p>
        </form>
    );
}

function DaysTable({ days }: { days: SalesDay[] }) {
    const [sort, setSort] = useState<ListSort | null>(null);
    const sortedDays = sortRows(
        days,
        sort,
        (day, column) => day[column as keyof SalesDay],
    );

    return (
        <details>
            <summary className="cursor-pointer text-sm text-muted-foreground hover:text-foreground">
                Show as a table
            </summary>
            <div className="mt-3 max-h-96 overflow-y-auto rounded-lg border">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <SortableHead
                                column="date"
                                sort={sort}
                                onSort={setSort}
                            >
                                Day
                            </SortableHead>
                            <SortableHead
                                column="orders_count"
                                sort={sort}
                                onSort={setSort}
                                className="text-right"
                            >
                                Orders
                            </SortableHead>
                            <SortableHead
                                column="revenue_cents"
                                sort={sort}
                                onSort={setSort}
                                className="text-right"
                            >
                                Revenue
                            </SortableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {sortedDays.map((day) => (
                            <TableRow key={day.date}>
                                <TableCell>{formatDay(day.date)}</TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {day.orders_count}
                                </TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {formatMoney(day.revenue_cents)}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>
        </details>
    );
}

function TopSkusTable({ skus }: { skus?: TopSku[] }) {
    const [sort, setSort] = useState<ListSort | null>(null);

    if (skus === undefined) {
        return <Skeleton className="h-70" />;
    }

    if (skus.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                No sales in this period.
            </p>
        );
    }

    return (
        <Table>
            <TableHeader>
                <TableRow>
                    <SortableHead
                        column="product_name"
                        sort={sort}
                        onSort={setSort}
                    >
                        SKU
                    </SortableHead>
                    <SortableHead
                        column="quantity"
                        sort={sort}
                        onSort={setSort}
                        className="text-right"
                    >
                        Sold
                    </SortableHead>
                    <SortableHead
                        column="revenue_cents"
                        sort={sort}
                        onSort={setSort}
                        className="text-right"
                    >
                        Revenue
                    </SortableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {sortRows(
                    skus,
                    sort,
                    (sku, column) => sku[column as keyof TopSku],
                ).map((sku) => (
                    <TableRow key={sku.sku_code}>
                        <TableCell>
                            <p className="font-medium break-words">
                                {sku.product_name}
                            </p>
                            <p className="text-xs break-all text-muted-foreground">
                                {sku.sku_code}
                            </p>
                        </TableCell>
                        <TableCell className="text-right tabular-nums">
                            {sku.quantity}
                        </TableCell>
                        <TableCell className="text-right tabular-nums">
                            {formatMoney(sku.revenue_cents)}
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}
