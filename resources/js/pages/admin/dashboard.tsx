import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AdminLayout from '@/layouts/admin-layout';

const upcomingSections = [
    {
        title: 'Catalog',
        description: 'Products, categories, variants and SKUs.',
    },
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
