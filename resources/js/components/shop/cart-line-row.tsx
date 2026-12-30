import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { formatOptions } from '@/lib/cart';
import { formatMoney } from '@/lib/money';
import { destroy, update } from '@/routes/cart/items';
import { show } from '@/routes/products';
import type { CartLine } from '@/types';

export default function CartLineRow({ line }: { line: CartLine }) {
    const [isBusy, setIsBusy] = useState(false);
    const [error, setError] = useState<string>();

    const options = {
        preserveScroll: true,
        onStart: () => setIsBusy(true),
        onSuccess: () => setError(undefined),
        onError: (errors: Record<string, string>) => setError(errors.quantity),
        onFinish: () => setIsBusy(false),
    };

    function setQuantity(quantity: number) {
        router.patch(update.url(line.sku_id), { quantity }, options);
    }

    return (
        <li className="flex gap-4 py-6">
            {line.image_url ? (
                <img
                    src={line.image_url}
                    alt=""
                    className="size-20 shrink-0 rounded-md border object-cover sm:size-24"
                />
            ) : (
                <div
                    aria-hidden="true"
                    className="size-20 shrink-0 rounded-md border bg-muted sm:size-24"
                />
            )}

            <div className="grid min-w-0 flex-1 content-start gap-3">
                <div className="flex items-start justify-between gap-4">
                    <div className="grid min-w-0 gap-1">
                        {line.is_available ? (
                            <Link
                                href={show(line.product_slug)}
                                className="font-medium break-words hover:underline"
                            >
                                {line.product_name}
                            </Link>
                        ) : (
                            <span className="font-medium break-words">
                                {line.product_name}
                            </span>
                        )}
                        {line.option_labels.length > 0 && (
                            <p className="text-sm text-muted-foreground">
                                {formatOptions(line.option_labels)}
                            </p>
                        )}
                        <p className="text-sm text-muted-foreground tabular-nums">
                            {formatMoney(line.unit_price_cents)} each
                        </p>
                    </div>
                    {line.is_available && (
                        <p className="font-medium tabular-nums">
                            {formatMoney(line.line_total_cents)}
                        </p>
                    )}
                </div>

                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div
                        role="group"
                        aria-label={`Quantity of ${line.product_name}`}
                        className="flex items-center gap-1"
                    >
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Decrease quantity"
                            disabled={
                                isBusy ||
                                line.quantity <= 1 ||
                                line.max_quantity === 0
                            }
                            onClick={() =>
                                setQuantity(
                                    Math.min(
                                        line.quantity - 1,
                                        line.max_quantity,
                                    ),
                                )
                            }
                        >
                            −
                        </Button>
                        <span
                            aria-live="polite"
                            className="w-10 text-center text-sm tabular-nums"
                        >
                            {line.quantity}
                        </span>
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Increase quantity"
                            disabled={
                                isBusy || line.quantity >= line.max_quantity
                            }
                            onClick={() => setQuantity(line.quantity + 1)}
                        >
                            +
                        </Button>
                    </div>
                    <Button
                        variant="ghost"
                        size="sm"
                        aria-label={`Remove ${line.product_name}`}
                        disabled={isBusy}
                        onClick={() =>
                            router.delete(destroy.url(line.sku_id), options)
                        }
                    >
                        Remove
                    </Button>
                </div>

                <InputError message={error ?? stockProblem(line)} />
            </div>
        </li>
    );
}

function stockProblem(line: CartLine): string | undefined {
    if (!line.is_available) {
        return 'This product is no longer available. Remove it to check out.';
    }

    if (line.max_quantity === 0) {
        return 'This product is out of stock. Remove it to check out.';
    }

    if (line.quantity > line.max_quantity) {
        return `Only ${line.max_quantity} left. Lower the quantity to check out.`;
    }

    return undefined;
}
