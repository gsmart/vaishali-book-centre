@extends('layouts.site')

@section('title', 'Payment simulator | Vaishali Book Centre')
@section('heading', 'Payment simulator')
@section('breadcrumb', 'Payment simulator')
@push('styles')<link rel="stylesheet" href="{{ App\Support\Asset::url('css/pages/library.css') }}">@endpush

@section('content')
<section class="section-padding vbc-library">
    <div class="section-container p-l-r vbc-narrow">
        <h2>Pretend payment of {{ App\Support\Money::format($order->amount_paise) }}</h2>
        <p>{{ $order->code() }}, {{ $order->item_name }}. No money moves here. Choose what the payment company should answer.</p>
        <form method="post" action="{{ route('account.orders.simulate', $order) }}" class="vbc-simulator">
            @csrf
            <button type="submit" name="result" value="success" class="button vbc-solid-button">Payment works</button>
            <button type="submit" name="result" value="failure" class="button vbc-line-button">Payment fails</button>
            <button type="submit" name="result" value="cancel" class="button vbc-line-button">Customer cancels</button>
        </form>
    </div>
</section>
@endsection
