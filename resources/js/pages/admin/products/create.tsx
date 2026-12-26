import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ProductForm from '@/components/admin/product-form';
import TextLink from '@/components/text-link';
import { Card, CardContent } from '@/components/ui/card';
import AdminLayout from '@/layouts/admin-layout';
import { create as createCategory } from '@/routes/admin/categories';
import type { CategoryOption } from '@/types';

export default function CreateProduct({
    categories,
}: {
    categories: CategoryOption[];
}) {
    return (
        <>
            <Head title="New product" />

            <div className="flex max-w-3xl flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        New product
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        It is saved as a draft. You add images and variants
                        next.
                    </p>
                </div>

                <Card>
                    <CardContent>
                        {categories.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Every product needs a category.{' '}
                                <TextLink href={createCategory()}>
                                    Create a category
                                </TextLink>{' '}
                                first.
                            </p>
                        ) : (
                            <ProductForm categories={categories} />
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

CreateProduct.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
