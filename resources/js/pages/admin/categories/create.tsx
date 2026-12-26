import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import CategoryForm from '@/components/admin/category-form';
import AdminLayout from '@/layouts/admin-layout';
import { store } from '@/routes/admin/categories';
import type { CategoryOption } from '@/types';

export default function CreateCategory({
    parents,
}: {
    parents: CategoryOption[];
}) {
    return (
        <>
            <Head title="New category" />

            <div className="flex flex-col gap-6">
                <h1 className="text-2xl font-semibold tracking-tight">
                    New category
                </h1>

                <CategoryForm
                    {...store.form()}
                    parents={parents}
                    submitLabel="Create category"
                />
            </div>
        </>
    );
}

CreateCategory.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
