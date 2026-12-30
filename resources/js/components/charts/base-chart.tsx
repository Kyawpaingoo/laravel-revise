import Highcharts from 'highcharts';
import 'highcharts/modules/accessibility';
import { HighchartsReact } from 'highcharts-react-official';

const mutedText = { color: 'var(--muted-foreground)', fontSize: '0.75rem' };

const theme: Highcharts.Options = {
    chart: {
        backgroundColor: 'transparent',
        spacing: [8, 0, 0, 0],
        style: { fontFamily: 'inherit' },
    },
    title: { text: undefined },
    credits: { enabled: false },
    legend: { enabled: false },
    colors: ['var(--chart-1)'],
    xAxis: {
        labels: { style: mutedText },
        lineColor: 'var(--border)',
        tickLength: 0,
    },
    yAxis: {
        title: { text: undefined },
        labels: { style: mutedText },
        gridLineColor: 'var(--border)',
    },
    tooltip: {
        backgroundColor: 'var(--popover)',
        borderColor: 'var(--border)',
        borderRadius: 8,
        shadow: false,
        style: { color: 'var(--popover-foreground)', fontSize: '0.8125rem' },
    },
};

/** Highcharts with the UI kit's colors, fonts and grid lines. */
export default function BaseChart({
    options,
}: {
    options: Highcharts.Options;
}) {
    return (
        <HighchartsReact
            highcharts={Highcharts}
            options={Highcharts.merge(theme, options)}
        />
    );
}
