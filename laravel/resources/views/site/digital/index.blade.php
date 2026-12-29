@extends('layouts.site')

@section('title', ($collection?->name ?? 'Digital Catalogues').' | Vaishali Book Centre')
@section('heading', $collection?->name ?? 'Digital Catalogues')
@section('breadcrumb', $collection?->name ?? 'Digital Catalogues')
@section('banner', asset('theme/media/banner/vbc_catalogue_banner.jpg.jpeg'))
@push('styles')<link rel="stylesheet" href="{{ App\Support\Asset::url('css/pages/library.css') }}">@endpush

@section('content')
<section class="section-padding vbc-library">
    <div class="section-container p-l-r">
        <div class="vbc-library-intro">
            <h2>Read our catalogues online</h2>
            <p>Look at the preview pages first. When you order a title, you can read all of it on this website for the time shown.</p>
        </div>
        @if ($collections->isNotEmpty())
            <nav class="vbc-library-filter" aria-label="Collections">
                <a href="{{ route('digital.index') }}" @if (! $collection) aria-current="true" @endif>All</a>
                @foreach ($collections as $option)<a href="{{ route('digital.index', ['collection' => $option->slug]) }}" @if ($collection?->is($option)) aria-current="true" @endif>{{ $option->name }}</a>@endforeach
            </nav>
        @endif
        @if ($titles->isEmpty())
            <p class="vbc-box-empty">Our digital catalogues are coming soon.</p>
        @else
            <div class="row" data-infinite>
                @foreach ($titles as $title)<div class="col-lg-3 col-md-4 col-6">@include('site.digital.card')</div>@endforeach
            </div>
            @include('site.products.load-more', ['items' => $titles])
        @endif
        <p class="vbc-library-more"><a class="vbc-packaging-view-button" href="{{ route('subscription') }}">See plans for more than one catalogue</a></p>
    </div>
</section>
@endsection
