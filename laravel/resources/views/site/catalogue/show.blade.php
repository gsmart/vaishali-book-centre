@extends('layouts.site')

@section('title', "Catalogue {$number} | Vaishali Book Centre")
@section('heading', "Catalogue {$number}")
@section('breadcrumb')
    <a href="{{ route('catalogue.index') }}">Catalogue</a><span class="delimiter"></span>Catalogue {{ $number }}
@endsection
@section('banner', asset('theme/media/banner/vbc_catalogue_banner.jpg.jpeg'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/catalogue-show.css') }}" type="text/css">
@endpush

@section('content')
    <div class="page-catalogue-publishing">
        <section class="section section-padding vbc-catalogue-download-gallery">
            <div class="section-container">
                <div class="vbc-catalogue-gallery-heading">
                    <span class="vbc-catalogue-kicker">CATALOGUE COLLECTION</span>
                    <h2>Catalogue {{ $number }}</h2>
                    <p>Explore more pages from this jewellery catalogue. These images are temporary samples and can be replaced with the final catalogue artwork.</p>
                </div>
                <div class="vbc-catalogue-download-grid">
                    @foreach ($images as $image)
                        <article class="vbc-catalogue-download-card">
                            <a class="vbc-catalogue-image-link" href="{{ $image }}">
                                <img src="{{ $image }}" alt="Catalogue {{ $number }} sample page {{ $loop->iteration }}" loading="lazy">
                            </a>
                        </article>
                    @endforeach
                </div>
                <div style="text-align:center;margin-top:35px">
                    <a class="vbc-packaging-view-button" href="{{ route('catalogue.index') }}">Back to Catalogue</a>
                    <a class="vbc-packaging-view-button" href="{{ route('contact', ['about' => "Catalogue {$number}"]) }}">Enquire</a>
                </div>
            </div>
        </section>
    </div>
@endsection
