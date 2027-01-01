import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode, SubmitEvent } from 'react';
import FormSheet from '@/components/admin/form-sheet';
import ImportForm from '@/components/admin/import-form';
import SortableHead from '@/components/admin/sortable-head';
import ConfirmDialog from '@/components/confirm-dialog';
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
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AdminLayout from '@/layouts/admin-layout';
import { formatDateTime } from '@/lib/date';
import { sortQuery, visitSorted } from '@/lib/list-sort';
import {
    create,
    destroy,
    download,
    edit,
    index,
} from '@/routes/admin/products';
import imports from '@/routes/admin/products/imports';
import type {
    CategoryOption,
    ListSort,
    Paginated,
    ProductListItem,
    ProductStatus,
} from '@/types';

type Filters = {
    search: string;
    category: number | null;
    status: ProductStatus | null;
};

export default function ProductsIndex({
    products,
    filters,
    sort,
    categories,
    form,
}: {
    products: Paginated<ProductListItem>;
    filters: Filters;
    sort: ListSort | null;
    categories: CategoryOption[];
    /** The form open over the list, if any. */
    form: 'import' | null;
}) {
    const isFiltered =
        filters.search !== '' ||
        filters.category !== null ||
        filters.status !== null;

    const query = {
        search: filters.search || undefined,
        category: filters.category ?? undefined,
        status: filters.status ?? undefined,
        ...sortQuery(sort),
    };
    const pageQuery = {
        ...query,
        page: products.current_page > 1 ? products.current_page : undefined,
    };

    return (
        <>
            <Head title={form === null ? 'Products' : 'Import products'} />

            <div className="flex flex-col gap-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Products
                    </h1>
                    <div className="flex flex-wrap gap-2">
                        <a
                            href={download.url({ query })}
                            className={buttonVariants({ variant: 'outline' })}
                        >
                            Export Excel
                        </a>
                        <Link
                            href={imports.create({ query: pageQuery })}
                            preserveState
                            preserveScroll
                            className={buttonVariants({ variant: 'outline' })}
                        >
                            Import Excel
                        </Link>
                        <Link href={create()} className={buttonVariants()}>
                            New product
                        </Link>
                    </div>
                </div>

                {(isFiltered || products.total > 0) && (
                    <ProductFilters
                        sort={sort}
                        filters={filters}
                        categories={categories}
                        isFiltered={isFiltered}
                    />
                )}

                {products.data.length === 0 ? (
                    <EmptyState
                        isFiltered={isFiltered}
                        hasProducts={products.total > 0}
                    />
                ) : (
                    <ProductTable products={products.data} sort={sort} />
                )}

                <Pagination page={products} showSinglePage />
            </div>

            <FormSheet
                open={form !== null}
                closeUrl={index.url({ query: pageQuery })}
                title="Import products"
            >
                <ImportForm
                    {...imports.store.form()}
                    sampleUrl={imports.sample.url()}
                    description="Adds the products in the file with their variants, prices and stock. Products and SKUs that already exist are skipped, not changed."
                />
            </FormSheet>
        </>
    );
}

ProductsIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function ProductFilters({
    filters,
    sort,
    categories,
    isFiltered,
}: {
    filters: Filters;
    sort: ListSort | null;
    categories: CategoryOption[];
    isFiltered: boolean;
}) {
    const [values, setValues] = useState(filters);

    function apply(next: Filters) {
        setValues(next);
        router.get(
            index.url({
                query: {
                    search: next.search.trim() || undefined,
                    category: next.category ?? undefined,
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
            className="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto]"
        >
            <div className="grid gap-2">
                <Label htmlFor="search">Search</Label>
                <Input
                    id="search"
                    type="search"
                    value={values.search}
                    maxLength={255}
                    placeholder="Name or SKU code"
                    onChange={(event) =>
                        setValues({ ...values, search: event.target.value })
                    }
                />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="category">Category</Label>
                <Select
                    id="category"
                    value={values.category ?? ''}
                    onChange={(event) =>
                        apply({
                            ...values,
                            category: event.target.value
                                ? Number(event.target.value)
                                : null,
                        })
                    }
                >
                    <option value="">All categories</option>
                    {categories.map((category) => (
                        <option key={category.id} value={category.id}>
                            {'\u00A0'.repeat(category.depth * 4)}
                            {category.name}
                        </option>
                    ))}
                </Select>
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
                                null) as ProductStatus | null,
                        })
                    }
                >
                    <option value="">All statuses</option>
                    <option value="draft">Draft</option>
                    <option value="active">Active</option>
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

function EmptyState({
    isFiltered,
    hasProducts,
}: {
    isFiltered: boolean;
    hasProducts: boolean;
}) {
    let title = 'No products yet';
    let description = 'Create your first product to start your catalog.';
    let action = (
        <Link href={create()} className={buttonVariants()}>
            New product
        </Link>
    );

    if (hasProducts) {
        title = 'Nothing on this page';
        description = 'The list is shorter than this page number.';
        action = (
            <Link
                href={index()}
                className={buttonVariants({ variant: 'outline' })}
            >
                Go to the first page
            </Link>
        );
    } else if (isFiltered) {
        title = 'No matching products';
        description = 'Try a different search or clear the filters.';
        action = (
            <Link
                href={index()}
                className={buttonVariants({ variant: 'outline' })}
            >
                Clear filters
            </Link>
        );
    }

    return (
        <div className="flex flex-col items-center gap-4 rounded-lg border border-dashed px-4 py-12 text-center">
            <div className="grid gap-1">
                <h2 className="font-medium">{title}</h2>
                <p className="text-sm text-muted-foreground">{description}</p>
            </div>
            {action}
        </div>
    );
}

function ProductTable({
    products,
    sort,
}: {
    products: ProductListItem[];
    sort: ListSort | null;
}) {
    const [productToDelete, setProductToDelete] =
        useState<ProductListItem | null>(null);
    const [isDeleting, setIsDeleting] = useState(false);

    function deleteProduct() {
        if (productToDelete === null) {
            return;
        }

        // The server returns to the unfiltered list, so drop the filter state.
        router.delete(destroy.url(productToDelete.id), {
            preserveState: false,
            onStart: () => setIsDeleting(true),
            onFinish: () => {
                setIsDeleting(false);
                setProductToDelete(null);
            },
        });
    }

    return (
        <>
            <div className="rounded-lg border">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <SortableHead
                                column="name"
                                sort={sort}
                                onSort={visitSorted}
                            >
                                Product
                            </SortableHead>
                            <SortableHead
                                column="category_name"
                                sort={sort}
                                onSort={visitSorted}
                            >
                                Category
                            </SortableHead>
                            <SortableHead
                                column="status"
                                sort={sort}
                                onSort={visitSorted}
                            >
                                Status
                            </SortableHead>
                            <SortableHead
                                column="skus_count"
                                sort={sort}
                                onSort={visitSorted}
                                className="text-right"
                            >
                                SKUs
                            </SortableHead>
                            <SortableHead
                                column="total_stock"
                                sort={sort}
                                onSort={visitSorted}
                                className="text-right"
                            >
                                Stock
                            </SortableHead>
                            <SortableHead
                                column="created_at"
                                sort={sort}
                                onSort={visitSorted}
                            >
                                Created at
                            </SortableHead>
                            <TableHead>
                                <span className="sr-only">Actions</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {products.map((product) => (
                            <TableRow key={product.id}>
                                <TableCell>
                                    <div className="flex min-w-48 items-center gap-3">
                                        {product.image_url ? (
                                            <img
                                                src={product.image_url}
                                                alt=""
                                                loading="lazy"
                                                className="size-10 shrink-0 rounded-md border object-cover"
                                            />
                                        ) : (
                                            <div
                                                aria-hidden="true"
                                                className="size-10 shrink-0 rounded-md border bg-muted"
                                            />
                                        )}
                                        <div className="min-w-0">
                                            <Link
                                                href={edit(product.id)}
                                                className="font-medium break-words hover:underline"
                                            >
                                                {product.name}
                                            </Link>
                                            <p className="text-xs break-all text-muted-foreground">
                                                {product.slug}
                                            </p>
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell>
                                    {product.category_name ?? (
                                        <span className="text-muted-foreground">
                                            None
                                        </span>
                                    )}
                                </TableCell>
                                <TableCell>
                                    <Badge
                                        variant={
                                            product.status === 'active'
                                                ? 'success'
                                                : 'secondary'
                                        }
                                    >
                                        {product.status === 'active'
                                            ? 'Active'
                                            : 'Draft'}
                                    </Badge>
                                </TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {product.skus_count}
                                </TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {product.total_stock}
                                </TableCell>
                                <TableCell className="whitespace-nowrap">
                                    {product.created_at &&
                                        formatDateTime(product.created_at)}
                                </TableCell>
                                <TableCell>
                                    <div className="flex justify-end gap-2">
                                        <Link
                                            href={edit(product.id)}
                                            aria-label={`Edit ${product.name}`}
                                            className={buttonVariants({
                                                variant: 'outline',
                                                size: 'sm',
                                            })}
                                        >
                                            Edit
                                        </Link>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            aria-label={`Delete ${product.name}`}
                                            onClick={() =>
                                                setProductToDelete(product)
                                            }
                                        >
                                            Delete
                                        </Button>
                                    </div>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>

            <ConfirmDialog
                open={productToDelete !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setProductToDelete(null);
                    }
                }}
                onConfirm={deleteProduct}
                processing={isDeleting}
                title="Delete product?"
                description={`“${productToDelete?.name}” will be removed from the store and this list.`}
            />
        </>
    );
}
