@extends('layouts.site')

@section('title', 'Archive | Vaishali Book Centre')
@section('heading', 'Archive')
@section('breadcrumb', 'Archive')
@section('banner', asset('theme/media/banner/vbc_catalogue_banner.jpg.jpeg'))
@push('styles')<link rel="stylesheet" href="{{ App\Support\Asset::url('css/pages/library.css') }}">@endpush

@section('content')
<section class="section-padding vbc-library">
    <div class="section-container p-l-r">
        <div class="vbc-library-intro">
            <h2>From our archives</h2>
            <p>Older catalogues, free to read here.</p>
        </div>
        @if ($titles->isEmpty())
            <p class="vbc-box-empty">We are preparing the first catalogues for the archive.</p>
        @else
            <div class="row" data-infinite>
                @foreach ($titles as $title)<div class="col-lg-3 col-md-4 col-6">@include('site.digital.card')</div>@endforeach
            </div>
            @include('site.products.load-more', ['items' => $titles])
        @endif
    </div>
</section>
@endsection
