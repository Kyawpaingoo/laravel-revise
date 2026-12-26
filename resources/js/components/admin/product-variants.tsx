import { useState } from 'react';
import {
    hasOptionChanges,
    toOptionDrafts,
} from '@/components/admin/product-options-draft';
import type { OptionDraft } from '@/components/admin/product-options-draft';
import ProductOptionsForm from '@/components/admin/product-options-form';
import ProductSkuTable from '@/components/admin/product-sku-table';
import type { ProductDetail } from '@/types';

/** Edits the product's options and the SKUs made from them. */
export default function ProductVariants({
    product,
}: {
    product: ProductDetail;
}) {
    // Null until the admin edits something, so saved options show as they are.
    const [editedOptions, setEditedOptions] = useState<OptionDraft[] | null>(
        null,
    );
    // A new Inertia visit cancels the one in progress, so allow one at a time.
    const [isBusy, setIsBusy] = useState(false);

    const drafts = editedOptions ?? toOptionDrafts(product.options);
    const hasUnsavedOptions = hasOptionChanges(drafts, product.options);

    return (
        <section
            aria-label={`Variants of ${product.name}`}
            className="grid gap-6"
        >
            <ProductOptionsForm
                product={product}
                drafts={drafts}
                onDraftsChange={setEditedOptions}
                hasChanges={hasUnsavedOptions}
                isBusy={isBusy}
                onBusyChange={setIsBusy}
            />
            <ProductSkuTable
                product={product}
                hasUnsavedOptions={hasUnsavedOptions}
                isBusy={isBusy}
                onBusyChange={setIsBusy}
            />
        </section>
    );
}
