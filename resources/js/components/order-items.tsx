import { formatOptions } from '@/lib/cart';
import { formatMoney } from '@/lib/money';
import type { OrderItem } from '@/types';

export default function OrderItems({
    items,
    showSkuCodes = false,
}: {
    items: OrderItem[];
    showSkuCodes?: boolean;
}) {
    return (
        <ul className="divide-y text-sm">
            {items.map((item) => (
                <li
                    key={item.id}
                    className="flex justify-between gap-4 py-3 first:pt-0"
                >
                    <div className="grid min-w-0 gap-1">
                        <p className="font-medium break-words">
                            {item.product_name}
                        </p>
                        {item.option_labels.length > 0 && (
                            <p className="text-muted-foreground">
                                {formatOptions(item.option_labels)}
                            </p>
                        )}
                        {showSkuCodes && (
                            <p className="break-all text-muted-foreground">
                                {item.sku_code}
                            </p>
                        )}
                        <p className="text-muted-foreground tabular-nums">
                            {formatMoney(item.unit_price_cents)} ×{' '}
                            {item.quantity}
                        </p>
                    </div>
                    <p className="tabular-nums">
                        {formatMoney(item.line_total_cents)}
                    </p>
                </li>
            ))}
        </ul>
    );
}
