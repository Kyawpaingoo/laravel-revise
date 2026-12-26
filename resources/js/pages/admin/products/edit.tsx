import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ProductForm from '@/components/admin/product-form';
import ProductImages from '@/components/admin/product-images';
import ProductVariants from '@/components/admin/product-variants';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AdminLayout from '@/layouts/admin-layout';
import { index } from '@/routes/admin/products';
import type { CategoryOption, ProductDetail } from '@/types';

export default function EditProduct({
    product,
    categories,
}: {
    product: ProductDetail;
    categories: CategoryOption[];
}) {
    return (
        <>
            <Head title={`Edit ${product.name}`} />

            <div className="flex max-w-5xl flex-col gap-6">
                <div>
                    <Link
                        href={index()}
                        className="text-sm text-muted-foreground hover:text-foreground"
                    >
                        &larr; Products
                    </Link>
                    <h1 className="text-2xl font-semibold tracking-tight break-words">
                        {product.name}
                    </h1>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Details</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <ProductForm
                            key={product.id}
                            product={product}
                            categories={categories}
                        />
                    </CardContent>
                </Card>

                <ProductImages product={product} />
                <ProductVariants product={product} />
            </div>
        </>
    );
}

EditProduct.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
