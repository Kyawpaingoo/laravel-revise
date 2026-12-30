import { lazy } from 'react';
import ChartFrame, { ChartSkeleton } from '@/components/charts/chart-frame';
import { formatDay } from '@/lib/date';
import { formatMoney, formatMoneyCompact } from '@/lib/money';
import type { SalesDay } from '@/types';

const BaseChart = lazy(() => import('@/components/charts/base-chart'));

const HEIGHT = 280;
const DAY = 24 * 60 * 60 * 1000;

/** Revenue by day. Omit `days` while they are loading. */
export default function RevenueChart({ days }: { days?: SalesDay[] }) {
    if (days === undefined) {
        return <ChartSkeleton height={HEIGHT} />;
    }

    return (
        <ChartFrame
            height={HEIGHT}
            isEmpty={days.every((day) => day.orders_count === 0)}
            emptyMessage="No sales in this period."
        >
            <BaseChart
                options={{
                    chart: { type: 'area', height: HEIGHT },
                    accessibility: {
                        description: 'Revenue by day in Myanmar kyat.',
                    },
                    xAxis: {
                        type: 'datetime',
                        minTickInterval: DAY,
                        tickPixelInterval: 110,
                        labels: {
                            formatter: ({ value }) => formatDay(toDay(value)),
                        },
                        crosshair: { color: 'var(--border)', width: 1 },
                    },
                    yAxis: {
                        min: 0,
                        labels: {
                            formatter: ({ value }) =>
                                formatMoneyCompact(Number(value)),
                        },
                    },
                    plotOptions: {
                        area: {
                            lineWidth: 2,
                            fillOpacity: 0.1,
                            marker: {
                                enabled: days.length === 1,
                                symbol: 'circle',
                                radius: 4,
                            },
                        },
                    },
                    tooltip: {
                        formatter() {
                            const day = days[this.index];
                            const orders =
                                day.orders_count === 1 ? 'order' : 'orders';

                            return `${formatDay(day.date)}<br><b>${formatMoney(day.revenue_cents)}</b><br>${day.orders_count} ${orders}`;
                        },
                    },
                    series: [
                        {
                            type: 'area',
                            name: 'Revenue',
                            data: days.map((day) => [
                                Date.parse(day.date),
                                day.revenue_cents,
                            ]),
                        },
                    ],
                }}
            />
        </ChartFrame>
    );
}

/** The axis is in UTC, where `Date.parse` puts the start of each day. */
function toDay(time: number | string): string {
    return new Date(time).toISOString().slice(0, 10);
}
