import { lazy } from 'react';
import ChartFrame, { ChartSkeleton } from '@/components/charts/chart-frame';
import { formatMoney, formatMoneyCompact } from '@/lib/money';
import type { TopProduct } from '@/types';

const BaseChart = lazy(() => import('@/components/charts/base-chart'));

const LOADING_HEIGHT = 280;
const BAR_SPACE = 36;

/** The best-selling products by revenue. Omit `products` while they are loading. */
export default function TopProductsChart({
    products,
}: {
    products?: TopProduct[];
}) {
    if (products === undefined) {
        return <ChartSkeleton height={LOADING_HEIGHT} />;
    }

    const height =
        products.length === 0
            ? LOADING_HEIGHT
            : products.length * BAR_SPACE + BAR_SPACE;

    return (
        <ChartFrame
            height={height}
            isEmpty={products.length === 0}
            emptyMessage="No sales in this period."
        >
            <BaseChart
                options={{
                    chart: { type: 'bar', height },
                    accessibility: {
                        description:
                            'Best-selling products by revenue in Myanmar kyat.',
                    },
                    xAxis: {
                        categories: products.map((product) =>
                            escapeHtml(product.product_name),
                        ),
                        labels: { style: { color: 'var(--foreground)' } },
                    },
                    yAxis: { min: 0, visible: false, maxPadding: 0.3 },
                    plotOptions: {
                        bar: {
                            maxPointWidth: 20,
                            borderWidth: 0,
                            borderRadius: 4,
                            dataLabels: {
                                enabled: true,
                                crop: false,
                                overflow: 'allow',
                                formatter() {
                                    return formatMoneyCompact(this.y ?? 0);
                                },
                                style: {
                                    color: 'var(--foreground)',
                                    fontWeight: 'normal',
                                    textOutline: 'none',
                                },
                            },
                        },
                    },
                    tooltip: {
                        formatter() {
                            const product = products[this.index];

                            return `${escapeHtml(product.product_name)}<br><b>${formatMoney(product.revenue_cents)}</b><br>${product.quantity} sold`;
                        },
                    },
                    series: [
                        {
                            type: 'bar',
                            name: 'Revenue',
                            data: products.map(
                                (product) => product.revenue_cents,
                            ),
                        },
                    ],
                }}
            />
        </ChartFrame>
    );
}

/** Highcharts reads labels as HTML. */
function escapeHtml(text: string): string {
    return text
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;');
}
