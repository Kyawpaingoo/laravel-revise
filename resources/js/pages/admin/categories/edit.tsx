import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import CategoryForm from '@/components/admin/category-form';
import AdminLayout from '@/layouts/admin-layout';
import { update } from '@/routes/admin/categories';
import type { CategoryFormData, CategoryOption } from '@/types';

export default function EditCategory({
    category,
    parents,
}: {
    category: CategoryFormData;
    parents: CategoryOption[];
}) {
    return (
        <>
            <Head title={`Edit ${category.name}`} />

            <div className="flex flex-col gap-6">
                <h1 className="text-2xl font-semibold tracking-tight break-words">
                    Edit {category.name}
                </h1>

                <CategoryForm
                    key={category.id}
                    {...update.form(category.id)}
                    category={category}
                    parents={parents}
                    submitLabel="Save changes"
                />
            </div>
        </>
    );
}

EditCategory.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
