@extends('layouts.site')

@section('title', $title->title.' | Vaishali Book Centre')
@section('heading', $title->title)
@section('breadcrumb')
    <a href="{{ route('digital.index') }}">Digital Catalogues</a><span class="delimiter"></span>{{ $title->title }}
@endsection
@section('banner', asset('theme/media/banner/vbc_catalogue_banner.jpg.jpeg'))
@push('styles')<link rel="stylesheet" href="{{ App\Support\Asset::url('css/pages/library.css') }}">@endpush

@section('content')
<section class="section-padding vbc-library">
    <div class="section-container p-l-r">
        @error('order')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
        <div class="vbc-title-detail">
            <div class="vbc-title-cover"><img src="{{ $title->coverUrl() }}" alt="Cover of {{ $title->title }}" width="525" height="700"></div>
            <div>
                <h2>{{ $title->title }} @if ($title->is_demo)<span class="vbc-demo">Demo</span>@endif</h2>
                @if ($title->edition)<p>{{ $title->edition }}</p>@endif
                @unless ($title->is_free)
                    <p class="vbc-design-price">{{ App\Support\Money::format($title->price_paise) }}</p>
                @endunless
                <dl class="vbc-title-facts">
                    @foreach (array_filter([
                        'Pages' => $title->pages_ready,
                        'Collection' => $title->category?->name,
                        'Reading time' => $title->is_free ? 'Free' : $title->months.' '.Str::plural('month', $title->months).' from the day your access opens',
                        'Where' => 'On this website, after you log in. There is no PDF to download.',
                    ]) as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
                </dl>
                <div class="vbc-title-actions">
                    @if ($canRead)
                        <a class="button vbc-solid-button" href="{{ route('digital.read', $title) }}">Read now</a>
                    @elseif ($title->previewPageNumbers())
                        <a class="button vbc-line-button" href="{{ route('digital.read', $title) }}">Read {{ count($title->previewPageNumbers()) }} preview {{ Str::plural('page', count($title->previewPageNumbers())) }}</a>
                    @endif
                    @unless ($title->is_free)
                        @include('site.digital.buy', ['type' => 'title', 'item' => $title, 'label' => $grant ? 'Renew' : 'Order'])
                    @endunless
                </div>
                @if ($grant)<p>You can read this until {{ $grant->ends_at->local('d M Y') }}.</p>@endif
                @if ($title->catalogue?->is_active)<p>Prefer paper? <a href="{{ $title->catalogue->url() }}">See the printed catalogue</a></p>@endif
            </div>
        </div>
        @if ($title->description)<p class="vbc-title-text">{{ $title->description }}</p>@endif
        @if ($plans->isNotEmpty() && ! $title->is_free)
            <h3>Plans that include this catalogue</h3>
            <div class="vbc-plans">@foreach ($plans as $plan)@include('site.digital.plan')@endforeach</div>
        @endif
    </div>
</section>
@endsection
