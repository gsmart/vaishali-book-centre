@extends('layouts.site')

@section('title', 'Photography | Vaishali Book Centre')
@section('heading', 'Photography')
@section('breadcrumb', 'Photography')
@section('banner', asset('theme/media/banner/vbc_catalogue_banner.jpg.jpeg'))

@push('styles')
    <link rel="stylesheet" href="{{ App\Support\Asset::url('css/pages/photography.css') }}" type="text/css">
@endpush

@section('content')
<div class="page-catalogue-publishing vbc-photography-page">
  <section class="section section-padding vbc-catalogue-intro">
    <div class="section-container">
      <div class="vbc-catalogue-intro-grid">
        <div class="vbc-catalogue-intro-copy">
          <span class="vbc-catalogue-kicker">OUR PHOTOGRAPHY SERVICES</span>
          <h2>Capturing Every Detail Beautifully</h2>
          <p>Professional photography that brings your jewellery, designs and collections to life. We focus on the details, textures and craftsmanship that make every piece special.</p>
          <p>Explore a selection of photography from our studio. This page is a starting layout, and the images and content can be updated as the photography portfolio takes shape.</p>
        </div>
        <div class="vbc-catalogue-intro-image">
          <img src="{{ asset('theme/media/banner/jewellery-1.webp') }}" alt="Jewellery photography showcase">
        </div>
      </div>
    </div>
  </section>
  <section class="section section-padding vbc-catalogue-download-gallery" style="background:transparent;">
    <div class="section-container">
      <div class="vbc-catalogue-gallery-heading">
        <span class="vbc-catalogue-kicker">PHOTOGRAPHY PORTFOLIO</span>
        <h2>Our Photography</h2>
        <p>A glimpse of the moments, designs and details we capture.</p>
      </div>
      <div class="vbc-catalogue-download-grid">
        <article class="vbc-catalogue-download-card"><a class="vbc-catalogue-image-link" href="{{ asset('theme/media/banner/jewellery-1.webp') }}"><img src="{{ asset('theme/media/banner/jewellery-1.webp') }}" alt="Jewellery photography sample 1" loading="lazy"></a></article>
        <article class="vbc-catalogue-download-card"><a class="vbc-catalogue-image-link" href="{{ asset('theme/media/banner/jewellery-2.webp') }}"><img src="{{ asset('theme/media/banner/jewellery-2.webp') }}" alt="Jewellery photography sample 2" loading="lazy"></a></article>
        <article class="vbc-catalogue-download-card"><a class="vbc-catalogue-image-link" href="{{ asset('theme/media/banner/jewellery-3.webp') }}"><img src="{{ asset('theme/media/banner/jewellery-3.webp') }}" alt="Jewellery photography sample 3" loading="lazy"></a></article>
        <article class="vbc-catalogue-download-card"><a class="vbc-catalogue-image-link" href="{{ asset('theme/media/banner/jewellery-4.webp') }}"><img src="{{ asset('theme/media/banner/jewellery-4.webp') }}" alt="Jewellery photography sample 4" loading="lazy"></a></article>
      </div>
    </div>
  </section>
</div>
@endsection
