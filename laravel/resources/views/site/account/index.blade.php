@extends('layouts.site')

@section('title', 'My Account | Vaishali Book Centre')
@section('heading', 'My Account')
@section('breadcrumb', 'My Account')
@push('styles')
    <link rel="stylesheet" href="{{ App\Support\Asset::url('css/pages/library.css') }}">
    <meta name="robots" content="noindex">
@endpush

@section('content')
@php $libraryIsOpen = App\Enums\Feature::DigitalLibrary->isOpen(); @endphp
<section class="section-padding vbc-library">
    <div class="section-container p-l-r">
        <div class="vbc-account-top">
            <h2>Welcome, {{ $user->name }}</h2>
            <p><a href="{{ route('profile.edit') }}">Change my details or password</a></p>
            <form method="post" action="{{ route('logout') }}">@csrf<button type="submit" class="vbc-text-button">Log out</button></form>
        </div>

        @if ($libraryIsOpen)
            <section class="vbc-account-part">
                <h3>My Library</h3>
                @if ($titles->isEmpty())
                    <p>You have no digital catalogues yet. <a href="{{ route('digital.index') }}">See what you can read</a></p>
                @else
                    <div class="row">
                        @foreach ($titles as [$title, $grant])
                            <div class="col-lg-3 col-md-4 col-6">
                                <div class="vbc-title-card text-center">
                                    <a class="vbc-title-cover" href="{{ route('digital.read', $title) }}"><img src="{{ $title->coverUrl() }}" alt="" loading="lazy" width="350" height="480"></a>
                                    <h4><a href="{{ route('digital.read', $title) }}">{{ $title->title }}</a></h4>
                                    <p>Until {{ $grant->ends_at->local('d M Y') }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        @if ($grants->isNotEmpty())
            <section class="vbc-account-part">
                <h3>My access</h3>
                <ul class="vbc-account-list">
                    @foreach ($grants as $grant)
                        <li>
                            <span><strong>{{ $grant->order->item_name }}</strong><br>{{ $grant->isCurrent() || $grant->starts_at->isFuture() ? 'Until' : 'Ended' }} {{ ($grant->revoked_at ?? $grant->ends_at)->local('d M Y') }}</span>
                            @if ($libraryIsOpen && $grant->item?->isForSale() && $grant->ends_at->lt(now()->addDays(60)))
                                <a href="{{ $grant->item instanceof App\Models\DigitalTitle ? $grant->item->url() : route('subscription') }}">Renew</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="vbc-account-part">
            <h3>Orders</h3>
            @if ($orders->isEmpty())<p>You have no orders yet.</p>
            @else
                <ul class="vbc-account-list">
                    @foreach ($orders as $order)
                        <li>
                            <span><a href="{{ route('account.orders.show', $order) }}"><strong>{{ $order->code() }}</strong></a> {{ $order->item_name }}<br>{{ $order->created_at->local('d M Y') }}, {{ App\Support\Money::format($order->amount_paise) }}</span>
                            <span>{{ $order->status->label() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($requests->isNotEmpty())
            <section class="vbc-account-part">
                <h3>Design requests</h3>
                <ul class="vbc-account-list">
                    @foreach ($requests as $designRequest)
                        <li><span><a href="{{ $designRequest->trackingUrl() }}"><strong>{{ $designRequest->code() }}</strong></a> {{ Str::limit($designRequest->brief, 60) }}</span><span>{{ $designRequest->status->label() }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</section>
@endsection
