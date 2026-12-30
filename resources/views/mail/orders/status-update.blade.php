<x-mail::message>
# {{ $subject }}

{{ $body }}

<x-mail::button :url="route('orders.show', $order->number)">
{{ __('View order') }}
</x-mail::button>

{{ config('app.name') }}
</x-mail::message>
