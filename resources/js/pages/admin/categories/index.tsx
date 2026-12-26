import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import { Badge } from '@/components/ui/badge';
import { Button, buttonVariants } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AdminLayout from '@/layouts/admin-layout';
import { create, destroy, edit } from '@/routes/admin/categories';
import type { CategoryListItem } from '@/types';

export default function CategoriesIndex({
    categories,
}: {
    categories: CategoryListItem[];
}) {
    const [categoryToDelete, setCategoryToDelete] =
        useState<CategoryListItem | null>(null);
    const [isDeleting, setIsDeleting] = useState(false);

    function deleteCategory() {
        if (!categoryToDelete) {
            return;
        }

        router.delete(destroy.url(categoryToDelete.id), {
            onStart: () => setIsDeleting(true),
            onFinish: () => {
                setIsDeleting(false);
                setCategoryToDelete(null);
            },
        });
    }

    return (
        <>
            <Head title="Categories" />

            <div className="flex flex-col gap-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Categories
                    </h1>
                    <Link href={create()} className={buttonVariants()}>
                        New category
                    </Link>
                </div>

                {categories.length === 0 ? (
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
                                    <TableHead>Name</TableHead>
                                    <TableHead>Slug</TableHead>
                                    <TableHead className="text-right">
                                        Products
                                    </TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead className="text-right">
                                        Actions
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {categories.map((category) => (
                                    <TableRow key={category.id}>
                                        <TableCell className="font-medium">
                                            <div
                                                style={{
                                                    paddingLeft: `${category.depth * 1.5}rem`,
                                                }}
                                            >
                                                {category.depth > 0 && (
                                                    <span className="sr-only">
                                                        {`Level ${category.depth + 1}: `}
                                                    </span>
                                                )}
                                                {category.name}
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
                                        <TableCell>
                                            <div className="flex justify-end gap-2">
                                                <Link
                                                    href={edit(category.id)}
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
            </div>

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
