---
paths:
    - 'resources/js/components/charts/**'
---

# Charts

## Highcharts only through shared chart components

Charts use Highcharts, wrapped in reusable components in `resources/js/components/charts` (e.g. RevenueChart, TopProductsChart). Pages never import Highcharts directly. Take series colours, fonts and grid lines from the UI kit's CSS-variable tokens. The server sends aggregated, cached data with money in cents, and the component formats it. Every chart needs a loading skeleton and an empty state.
