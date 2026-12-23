@extends('layouts.site')

@section('title', 'Jewellery Catalogue Publishing | Vaishali Book Centre')
@section('heading', 'Catalogue')
@section('breadcrumb', 'Catalogue')
@section('banner', asset('theme/media/banner/vbc_catalogue_banner.jpg.jpeg'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/catalogue.css') }}" type="text/css">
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
            <div class="vbc-packaging-product-grid">
                @foreach ($covers as $cover)
                    <article class="vbc-packaging-product-card">
                        <a class="vbc-packaging-product-image" href="{{ route('catalogue.show', $loop->iteration) }}">
                            <img src="{{ asset('theme/media/catalogue-downloads/'.$cover) }}" alt="Jewellery catalogue sample {{ $loop->iteration }}" loading="lazy">
                        </a>
                        <a class="vbc-packaging-view-button" href="{{ route('catalogue.show', $loop->iteration) }}">VIEW DETAILS</a>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endsection
