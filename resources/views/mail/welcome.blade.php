<x-mail::message>
# {{ __('Welcome to :name', ['name' => config('app.name')]) }}

{{ __('Your account is ready. You can now place orders and follow them in your order history.') }}

<x-mail::button :url="route('products.index')">
{{ __('Browse products') }}
</x-mail::button>

{{ config('app.name') }}
</x-mail::message>
