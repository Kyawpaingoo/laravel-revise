import { Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { formatMoney } from '@/lib/money';
import { show } from '@/routes/products';
import type { StoreProductListItem } from '@/types';

export default function ProductCard({
    product,
}: {
    product: StoreProductListItem;
}) {
    return (
        <article className="group relative flex flex-col gap-3">
            <div className="relative aspect-square overflow-hidden rounded-lg border bg-muted">
                {product.image_url ? (
                    <img
                        src={product.image_url}
                        alt=""
                        loading="lazy"
                        className="size-full object-cover transition-transform duration-300 group-hover:scale-105 motion-reduce:transition-none"
                    />
                ) : (
                    <div className="flex size-full items-center justify-center text-sm text-muted-foreground">
                        No image
                    </div>
                )}
                <div className="absolute top-2 left-2 flex flex-wrap gap-1">
                    {!product.is_in_stock && (
                        <Badge variant="secondary">Out of stock</Badge>
                    )}
                    {product.is_in_stock && product.is_on_sale && (
                        <Badge variant="destructive">Sale</Badge>
                    )}
                </div>
            </div>
            <div className="grid gap-1">
                <h3 className="text-sm font-medium break-words">
                    <Link
                        href={show(product.slug)}
                        className="rounded-sm outline-none group-hover:underline after:absolute after:inset-0 after:rounded-lg focus-visible:after:ring-[3px] focus-visible:after:ring-ring/50"
                    >
                        {product.name}
                    </Link>
                </h3>
                <p className="text-sm text-muted-foreground tabular-nums">
                    {product.min_price_cents < product.max_price_cents &&
                        'From '}
                    {formatMoney(product.min_price_cents)}
                </p>
            </div>
        </article>
    );
}
