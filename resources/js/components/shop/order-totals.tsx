import { formatMoney } from '@/lib/money';

export default function OrderTotals({
    subtotalCents,
    shippingCents,
    totalCents,
}: {
    subtotalCents: number;
    shippingCents: number;
    totalCents: number;
}) {
    return (
        <dl className="grid grid-cols-2 gap-y-2 text-sm tabular-nums">
            <dt className="text-muted-foreground">Subtotal</dt>
            <dd className="text-right">{formatMoney(subtotalCents)}</dd>
            <dt className="text-muted-foreground">Shipping</dt>
            <dd className="text-right">
                {shippingCents === 0 ? 'Free' : formatMoney(shippingCents)}
            </dd>
            <dt className="border-t pt-3 text-base font-semibold">Total</dt>
            <dd className="border-t pt-3 text-right text-base font-semibold">
                {formatMoney(totalCents)}
            </dd>
        </dl>
    );
}
