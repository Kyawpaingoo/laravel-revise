import { router } from '@inertiajs/react';
import { useState } from 'react';
import { countCombinations } from '@/components/admin/product-options-draft';
import SkuRow from '@/components/admin/sku-row';
import SortableHead from '@/components/admin/sortable-head';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import {
    Table,
    TableBody,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { sortRows } from '@/lib/list-sort';
import { store } from '@/routes/admin/products/skus';
import type { ListSort, ProductDetail, ProductSku } from '@/types';

function generateHint(missing: number, hasUnsavedOptions: boolean): string {
    if (hasUnsavedOptions) {
        return 'Save or discard your option changes before generating SKUs.';
    }

    if (missing === 0) {
        return 'Every combination of option values has a SKU.';
    }

    return `${missing} ${missing === 1 ? 'combination has' : 'combinations have'} no SKU yet. New SKUs start inactive, without a price or stock.`;
}

function sortValue(sku: ProductSku, column: string) {
    return column === 'variant'
        ? sku.option_labels.join(' / ')
        : sku[column as Exclude<keyof ProductSku, 'option_labels'>];
}

export default function ProductSkuTable({
    product,
    hasUnsavedOptions,
    isBusy,
    onBusyChange,
}: {
    product: ProductDetail;
    hasUnsavedOptions: boolean;
    isBusy: boolean;
    onBusyChange: (isBusy: boolean) => void;
}) {
    const [isGenerating, setIsGenerating] = useState(false);
    const [sort, setSort] = useState<ListSort | null>(null);
    const missing = Math.max(
        0,
        countCombinations(product.options) - product.skus.length,
    );

    function generate() {
        router.post(
            store.url(product.id),
            {},
            {
                preserveScroll: true,
                onStart: () => {
                    onBusyChange(true);
                    setIsGenerating(true);
                },
                onFinish: () => {
                    onBusyChange(false);
                    setIsGenerating(false);
                },
            },
        );
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>SKUs</CardTitle>
                <CardDescription>
                    The units you sell, each with its own price and stock.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-6">
                <div className="flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:gap-4">
                    <Button
                        variant="outline"
                        disabled={isBusy || hasUnsavedOptions || missing === 0}
                        aria-describedby="generate-skus-hint"
                        onClick={generate}
                    >
                        {isGenerating && <Spinner />}
                        Generate SKUs ({missing} missing)
                    </Button>
                    <p
                        id="generate-skus-hint"
                        className="text-sm text-muted-foreground"
                    >
                        {generateHint(missing, hasUnsavedOptions)}
                    </p>
                </div>

                {product.skus.length > 0 && (
                    <Table className="max-xl:block xl:[&_th]:px-1.5">
                        <TableHeader className="max-xl:hidden">
                            <TableRow>
                                <SortableHead
                                    column="variant"
                                    sort={sort}
                                    onSort={setSort}
                                >
                                    Variant
                                </SortableHead>
                                <SortableHead
                                    column="code"
                                    sort={sort}
                                    onSort={setSort}
                                >
                                    Code
                                </SortableHead>
                                <SortableHead
                                    column="price_cents"
                                    sort={sort}
                                    onSort={setSort}
                                >
                                    Price (Ks)
                                </SortableHead>
                                <SortableHead
                                    column="compare_at_price_cents"
                                    sort={sort}
                                    onSort={setSort}
                                >
                                    Compare-at (Ks)
                                </SortableHead>
                                <SortableHead
                                    column="stock"
                                    sort={sort}
                                    onSort={setSort}
                                >
                                    Stock
                                </SortableHead>
                                <SortableHead
                                    column="is_active"
                                    sort={sort}
                                    onSort={setSort}
                                >
                                    Active
                                </SortableHead>
                                <SortableHead
                                    column="created_at"
                                    sort={sort}
                                    onSort={setSort}
                                >
                                    Created at
                                </SortableHead>
                                <TableHead>
                                    <span className="sr-only">Actions</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody className="max-xl:grid max-xl:gap-4">
                            {sortRows(product.skus, sort, sortValue).map(
                                (sku) => (
                                    <SkuRow
                                        key={sku.id}
                                        productId={product.id}
                                        sku={sku}
                                        isBusy={isBusy}
                                        onBusyChange={onBusyChange}
                                    />
                                ),
                            )}
                        </TableBody>
                    </Table>
                )}
            </CardContent>
        </Card>
    );
}
