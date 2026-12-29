<x-mail::message>
# {{ __('Thank you for your order') }}

{{ __('We received your payment for order :number and will start preparing it.', ['number' => $order->number]) }}

<x-mail::table>
| {{ __('Product') }} | {{ __('Quantity') }} | {{ __('Total') }} |
| :------ | :------: | ------: |
@foreach ($order->items as $item)
| {{ $item->product_name }}@if ($item->option_labels) ({{ implode(', ', array_column($item->option_labels, 'value')) }})@endif | {{ $item->quantity }} | {{ \App\Support\Money::format($item->line_total_cents) }} |
@endforeach
| {{ __('Shipping') }} | | {{ \App\Support\Money::format($order->shipping_cents) }} |
| **{{ __('Total') }}** | | **{{ \App\Support\Money::format($order->total_cents) }}** |
</x-mail::table>

<x-mail::button :url="route('orders.show', $order->number)">
{{ __('View order') }}
</x-mail::button>

{{ config('app.name') }}
</x-mail::message>
