<x-mail::message>
# {{ $title }}

{{ $text }}

**Order:** {{ $order->code() }}<br>
**For:** {{ $order->item_name }}, {{ $order->period() }}<br>
**Amount:** {{ App\Support\Money::format($order->amount_paise) }}

<x-mail::button :url="$url">
Open the order
</x-mail::button>
</x-mail::message>
