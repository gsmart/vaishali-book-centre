@extends('layouts.site')

@section('title', 'Jewellery Catalogue Publishing | Vaishali Book Centre')
@section('heading', 'Catalogue')
@section('breadcrumb', 'Catalogue')
@section('banner', asset('theme/media/banner/vbc_catalogue_banner.jpg.jpeg'))

@push('styles')
    <link rel="stylesheet" href="{{ App\Support\Asset::url('css/pages/catalogue.css') }}" type="text/css">
@endpush

@section('content')
    <section class="vbc-packaging-intro">
        <div class="vbc-packaging-intro-inner">
            <span class="vbc-packaging-intro-kicker">OUR CATALOGUE COLLECTION</span>
            <h2>Explore Our Jewellery Catalogue</h2>
            <p>Discover a selection of jewellery catalogue designs showcasing collections, craftsmanship and presentation. Explore our catalogue samples below.</p>
        </div>
    </section>

    <section class="section section-padding vbc-packaging-gallery">
        <div class="section-container">
            @if ($types->isNotEmpty())
                <nav class="vbc-type-filter" aria-label="Filter by design type">
                    <a href="{{ route('catalogue.index') }}" @class(['current' => ! $type])>All</a>
                    @foreach ($types as $option)
                        <a href="{{ route('catalogue.index', ['type' => $option->id]) }}" @class(['current' => $type?->id === $option->id])>{{ $option->name }}</a>
                    @endforeach
                </nav>
            @endif

            @if ($catalogues->isEmpty())
                <p class="vbc-box-empty">Our catalogues are coming soon.</p>
            @else
                <div class="vbc-packaging-product-grid" data-infinite>
                    @foreach ($catalogues as $catalogue)
                        <article class="vbc-packaging-product-card">
                            <a class="vbc-packaging-product-image" href="{{ $catalogue->url() }}">
                                <img src="{{ $catalogue->previewUrl() }}" alt="{{ $catalogue->title }}" loading="lazy">
                            </a>
                            <div class="vbc-box-card-name">{{ $catalogue->title }}</div>
                            <a class="vbc-packaging-view-button" href="{{ $catalogue->url() }}">VIEW DETAILS</a>
                        </article>
                    @endforeach
                </div>
                @include('site.products.load-more', ['items' => $catalogues])
            @endif
        </div>
    </section>
@endsection
