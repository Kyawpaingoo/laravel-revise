import { router } from '@inertiajs/react';
import { useState } from 'react';
import { countCombinations } from '@/components/admin/product-options-draft';
import SkuRow from '@/components/admin/sku-row';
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
import { store } from '@/routes/admin/products/skus';
import type { ProductDetail } from '@/types';

function generateHint(missing: number, hasUnsavedOptions: boolean): string {
    if (hasUnsavedOptions) {
        return 'Save or discard your option changes before generating SKUs.';
    }

    if (missing === 0) {
        return 'Every combination of option values has a SKU.';
    }

    return `${missing} ${missing === 1 ? 'combination has' : 'combinations have'} no SKU yet. New SKUs start inactive, without a price or stock.`;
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
                    <Table className="max-xl:block">
                        <TableHeader className="max-xl:hidden">
                            <TableRow>
                                <TableHead>Variant</TableHead>
                                <TableHead>Code</TableHead>
                                <TableHead>Price (Ks)</TableHead>
                                <TableHead>Compare-at (Ks)</TableHead>
                                <TableHead>Stock</TableHead>
                                <TableHead>Active</TableHead>
                                <TableHead>
                                    <span className="sr-only">Actions</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody className="max-xl:grid max-xl:gap-4">
                            {product.skus.map((sku) => (
                                <SkuRow
                                    key={sku.id}
                                    productId={product.id}
                                    sku={sku}
                                    isBusy={isBusy}
                                    onBusyChange={onBusyChange}
                                />
                            ))}
                        </TableBody>
                    </Table>
                )}
            </CardContent>
        </Card>
    );
}
