import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import CategoryForm from '@/components/admin/category-form';
import ImportForm from '@/components/admin/import-form';
import FormSheet from '@/components/admin/form-sheet';
import SortableHead from '@/components/admin/sortable-head';
import ConfirmDialog from '@/components/confirm-dialog';
import { Badge } from '@/components/ui/badge';
import { Button, buttonVariants } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Pagination } from '@/components/ui/pagination';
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
    store,
    update,
} from '@/routes/admin/categories';
import imports from '@/routes/admin/categories/imports';
import type {
    CategoryFormData,
    CategoryListItem,
    CategoryOption,
    ListSort,
    Paginated,
} from '@/types';

export default function CategoriesIndex({
    categories,
    sort,
    form,
    category,
    parents,
}: {
    categories: Paginated<CategoryListItem>;
    sort: ListSort | null;
    /** The form open over the list, if any. */
    form: 'create' | 'edit' | 'import' | null;
    category: CategoryFormData | null;
    parents: CategoryOption[];
}) {
    const [categoryToDelete, setCategoryToDelete] =
        useState<CategoryListItem | null>(null);
    const [isDeleting, setIsDeleting] = useState(false);

    // Keeps the page and sort while categories are created, edited and deleted.
    const query = {
        page: categories.current_page > 1 ? categories.current_page : undefined,
        ...sortQuery(sort),
    };

    function deleteCategory() {
        if (!categoryToDelete) {
            return;
        }

        router.delete(destroy.url(categoryToDelete.id, { query }), {
            onStart: () => setIsDeleting(true),
            onFinish: () => {
                setIsDeleting(false);
                setCategoryToDelete(null);
            },
        });
    }

    const formTitle =
        form === 'import'
            ? 'Import categories'
            : category
              ? `Edit ${category.name}`
              : 'New category';

    return (
        <>
            <Head title={form === null ? 'Categories' : formTitle} />

            <div className="flex flex-col gap-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Categories
                    </h1>
                    <div className="flex flex-wrap gap-2">
                        <a
                            href={download.url({ query: sortQuery(sort) })}
                            className={buttonVariants({ variant: 'outline' })}
                        >
                            Export Excel
                        </a>
                        <Link
                            href={imports.create({ query })}
                            preserveState
                            preserveScroll
                            className={buttonVariants({ variant: 'outline' })}
                        >
                            Import Excel
                        </Link>
                        <Link
                            href={create({ query })}
                            preserveState
                            preserveScroll
                            className={buttonVariants()}
                        >
                            New category
                        </Link>
                    </div>
                </div>

                {categories.total === 0 ? (
                    <Card>
                        <CardContent className="text-center text-sm text-muted-foreground">
                            No categories yet. Create one to start organizing
                            your products.
                        </CardContent>
                    </Card>
                ) : (
                    <Card className="overflow-hidden py-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <SortableHead
                                        column="name"
                                        sort={sort}
                                        onSort={visitSorted}
                                    >
                                        Name
                                    </SortableHead>
                                    <SortableHead
                                        column="slug"
                                        sort={sort}
                                        onSort={visitSorted}
                                    >
                                        Slug
                                    </SortableHead>
                                    <SortableHead
                                        column="products_count"
                                        sort={sort}
                                        onSort={visitSorted}
                                        className="text-right"
                                    >
                                        Products
                                    </SortableHead>
                                    <SortableHead
                                        column="is_active"
                                        sort={sort}
                                        onSort={visitSorted}
                                    >
                                        Status
                                    </SortableHead>
                                    <SortableHead
                                        column="created_at"
                                        sort={sort}
                                        onSort={visitSorted}
                                    >
                                        Created at
                                    </SortableHead>
                                    <TableHead className="text-right">
                                        Actions
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {categories.data.map((category) => (
                                    <TableRow key={category.id}>
                                        <TableCell className="font-medium">
                                            <div
                                                style={{
                                                    paddingLeft: `${sort === null ? category.depth * 1.5 : 0}rem`,
                                                }}
                                            >
                                                {category.name}
                                                {category.parent_name !==
                                                    null && (
                                                    <p className="text-xs font-normal text-muted-foreground">
                                                        in{' '}
                                                        {category.parent_name}
                                                    </p>
                                                )}
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-muted-foreground">
                                            {category.slug}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {category.products_count}
                                        </TableCell>
                                        <TableCell>
                                            <Badge
                                                variant={
                                                    category.is_active
                                                        ? 'success'
                                                        : 'secondary'
                                                }
                                            >
                                                {category.is_active
                                                    ? 'Active'
                                                    : 'Inactive'}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="whitespace-nowrap">
                                            {category.created_at &&
                                                formatDateTime(
                                                    category.created_at,
                                                )}
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex justify-end gap-2">
                                                <Link
                                                    href={edit(category.id, {
                                                        query,
                                                    })}
                                                    preserveState
                                                    preserveScroll
                                                    aria-label={`Edit ${category.name}`}
                                                    className={buttonVariants({
                                                        variant: 'outline',
                                                        size: 'sm',
                                                    })}
                                                >
                                                    Edit
                                                </Link>
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    aria-label={`Delete ${category.name}`}
                                                    onClick={() =>
                                                        setCategoryToDelete(
                                                            category,
                                                        )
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
                    </Card>
                )}

                <Pagination page={categories} showSinglePage />
            </div>

            <FormSheet
                open={form !== null}
                closeUrl={index.url({ query })}
                title={formTitle}
            >
                {form === 'import' ? (
                    <ImportForm
                        {...imports.store.form()}
                        sampleUrl={imports.sample.url()}
                        description="Adds the categories in the file. Ones that already exist are skipped, not changed."
                    />
                ) : (
                    <CategoryForm
                        key={category?.id ?? 'new'}
                        {...(category
                            ? update.form(category.id, { query })
                            : store.form({ query }))}
                        category={category ?? undefined}
                        parents={parents}
                        submitLabel={
                            category ? 'Save changes' : 'Create category'
                        }
                    />
                )}
            </FormSheet>

            <ConfirmDialog
                open={categoryToDelete !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setCategoryToDelete(null);
                    }
                }}
                onConfirm={deleteCategory}
                title={`Delete ${categoryToDelete?.name ?? 'category'}?`}
                description="This cannot be undone. A category that still has subcategories or products cannot be deleted."
                processing={isDeleting}
            />
        </>
    );
}

CategoriesIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
