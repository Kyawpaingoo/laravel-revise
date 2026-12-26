import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { buttonVariants } from '@/components/ui/button';
import AdminLayout from '@/layouts/admin-layout';
import { index as categoriesIndex } from '@/routes/admin/categories';
import { index as productsIndex } from '@/routes/admin/products';

const upcomingSections = [
    {
        title: 'Orders',
        description: 'Order list, status updates and payments.',
    },
    { title: 'Insights', description: 'Sales report and customer management.' },
];

export default function Dashboard() {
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

                <div className="grid gap-4 md:grid-cols-3">
                    <Card>
                        <CardHeader>
                            <CardTitle>Catalog</CardTitle>
                            <CardDescription>
                                Products, categories, variants and SKUs.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="flex flex-wrap gap-2">
                            <Link
                                href={productsIndex()}
                                className={buttonVariants({
                                    variant: 'outline',
                                    size: 'sm',
                                })}
                            >
                                Products
                            </Link>
                            <Link
                                href={categoriesIndex()}
                                className={buttonVariants({
                                    variant: 'outline',
                                    size: 'sm',
                                })}
                            >
                                Categories
                            </Link>
                        </CardContent>
                    </Card>
                    {upcomingSections.map((section) => (
                        <Card key={section.title}>
                            <CardHeader>
                                <CardTitle>{section.title}</CardTitle>
                                <CardDescription>
                                    {section.description}
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <p className="text-sm text-muted-foreground">
                                    Coming in a later milestone.
                                </p>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </>
    );
}

Dashboard.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
