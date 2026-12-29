@extends('layouts.site')

@php use App\Enums\OrderStatus; use App\Support\Money; @endphp
@section('title', "Order {$order->code()} | Vaishali Book Centre")
@section('heading', 'Your order')
@section('breadcrumb')
    <a href="{{ route('account') }}">My Account</a><span class="delimiter"></span>{{ $order->code() }}
@endsection
@push('styles')<link rel="stylesheet" href="{{ App\Support\Asset::url('css/pages/library.css') }}">@endpush

@section('content')
<section class="section-padding vbc-library">
    <div class="section-container p-l-r vbc-narrow">
        @if (session('account_status'))<div class="alert alert-success" role="status">{{ session('account_status') }}</div>@endif
        @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

        <h2>{{ match ($order->status) {
            OrderStatus::Pending => 'Waiting for your payment',
            OrderStatus::Failed => 'The payment did not work',
            OrderStatus::Paid => 'Thank you. Your access is open.',
            OrderStatus::Cancelled => 'This order is cancelled',
            OrderStatus::Refunded => 'This order was refunded',
        } }}</h2>
        @if ($order->is_test)<p><span class="vbc-demo">Test order, no real money</span></p>@endif

        <dl class="vbc-title-facts">
            @foreach (array_filter([
                'Order' => $order->code(),
                'For' => $order->item_name,
                'Reading time' => $order->period(),
                'Amount' => Money::format($order->amount_paise),
                'Paid' => $order->paid_at?->local('d M Y'),
                'Open until' => $order->status === OrderStatus::Paid ? $order->grant?->ends_at->local('d M Y') : null,
            ]) as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
        </dl>

        @if ($order->status === OrderStatus::Paid)
            @if ($order->grant?->starts_at->isFuture())<p>These months start on {{ $order->grant->starts_at->local('d M Y') }}, after the access you already have.</p>@endif
            <p><a class="button vbc-solid-button" href="{{ $order->item instanceof App\Models\DigitalTitle ? route('digital.read', $order->item) : route('account') }}">{{ $order->item instanceof App\Models\DigitalTitle ? 'Read now' : 'Go to My Library' }}</a></p>
        @elseif ($order->status->canBePaid())
            @if ($order->driver->isTest())
                <p><a class="button vbc-solid-button" href="{{ $order->driver->gateway()->url($order) }}">{{ $order->status === OrderStatus::Failed ? 'Try again' : 'Pay now' }}</a></p>
            @else
                <h3>How to pay</h3>
                <p class="keep-lines">{{ $instructions ?? 'We will contact you about the payment.' }}</p>
                <p>Write <strong>{{ $order->code() }}</strong> with your payment. <a href="{{ route('contact', ['about' => "order {$order->code()}"]) }}#contact-form">Questions? Contact us</a></p>
            @endif
            <form method="post" action="{{ route('account.orders.cancel', $order) }}">@csrf<button type="submit" class="vbc-text-button">Cancel this order</button></form>
        @endif
    </div>
</section>
@endsection
