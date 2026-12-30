import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import AddToCartForm from '@/components/shop/add-to-cart-form';
import ProductGallery from '@/components/shop/product-gallery';
import VariantPicker from '@/components/shop/variant-picker';
import { findSku, initialSelection } from '@/components/shop/variant-selection';
import { Badge } from '@/components/ui/badge';
import ShopLayout from '@/layouts/shop-layout';
import { formatMoney } from '@/lib/money';
import { index } from '@/routes/products';
import type { StoreProductDetail, StoreSku } from '@/types';

const LOW_STOCK = 5;

export default function ProductShow({
    product,
}: {
    product: StoreProductDetail;
}) {
    const [selection, setSelection] = useState(() => initialSelection(product));
    const sku = findSku(product.skus, selection);

    return (
        <>
            <Head title={product.name}>
                {product.description && (
                    <meta
                        head-key="description"
                        name="description"
                        content={product.description.slice(0, 160)}
                    />
                )}
            </Head>

            <Breadcrumb product={product} />

            <div className="grid gap-8 md:grid-cols-2 lg:gap-12">
                <ProductGallery
                    key={product.id}
                    name={product.name}
                    images={product.images}
                />

                <div className="flex min-w-0 flex-col gap-6">
                    <div className="grid gap-3">
                        <h1 className="text-3xl font-semibold tracking-tight break-words">
                            {product.name}
                        </h1>
                        <div aria-live="polite">
                            <SkuSummary sku={sku} />
                        </div>
                    </div>

                    <VariantPicker
                        options={product.options}
                        skus={product.skus}
                        selection={selection}
                        onSelectionChange={setSelection}
                    />

                    {sku !== undefined && sku.stock > 0 && (
                        <AddToCartForm key={sku.id} sku={sku} />
                    )}

                    {product.description && (
                        <section className="grid gap-2 border-t pt-6">
                            <h2 className="text-sm font-medium">Description</h2>
                            <p className="text-sm leading-relaxed break-words whitespace-pre-line text-muted-foreground">
                                {product.description}
                            </p>
                        </section>
                    )}
                </div>
            </div>
        </>
    );
}

ProductShow.layout = (page: ReactNode) => <ShopLayout>{page}</ShopLayout>;

function Breadcrumb({ product }: { product: StoreProductDetail }) {
    return (
        <nav aria-label="Breadcrumb" className="mb-6">
            <ol className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                <li>
                    <Link href={index()} className="hover:text-foreground">
                        Products
                    </Link>
                </li>
                {product.categories.map((category) => (
                    <li key={category.id} className="flex items-center gap-2">
                        <span aria-hidden="true">/</span>
                        <Link
                            href={index({ query: { category: category.slug } })}
                            className="hover:text-foreground"
                        >
                            {category.name}
                        </Link>
                    </li>
                ))}
            </ol>
        </nav>
    );
}

function SkuSummary({ sku }: { sku: StoreSku | undefined }) {
    if (sku === undefined) {
        return (
            <p className="text-muted-foreground">
                This combination is not available.
            </p>
        );
    }

    return (
        <div className="grid justify-items-start gap-3">
            <p className="flex flex-wrap items-baseline gap-2 tabular-nums">
                <span className="text-2xl font-semibold">
                    {formatMoney(sku.price_cents)}
                </span>
                {sku.compare_at_price_cents !== null && (
                    <s className="text-muted-foreground">
                        <span className="sr-only">Was </span>
                        {formatMoney(sku.compare_at_price_cents)}
                    </s>
                )}
            </p>
            <StockBadge stock={sku.stock} />
        </div>
    );
}

function StockBadge({ stock }: { stock: number }) {
    if (stock <= 0) {
        return <Badge variant="secondary">Out of stock</Badge>;
    }

    if (stock <= LOW_STOCK) {
        return <Badge variant="destructive">Only {stock} left</Badge>;
    }

    return <Badge variant="success">{stock} in stock</Badge>;
}
