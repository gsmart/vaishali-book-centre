{{-- From html/shop-details.html. Ends in an enquiry: there is no cart or payment yet. --}}
@extends('layouts.site')

@section('title', $design->title.' | Vaishali Book Centre')
@section('heading', $design->title)
@section('breadcrumb')
    <a href="{{ route('designs.index') }}">Fine Jewellery</a><span class="delimiter"></span>{{ $design->title }}
@endsection
@section('banner', asset('theme/media/banner/vbc_about.jpg.jpeg'))

@section('content')
    <div class="shop-details">
        <div class="product-top-info">
            <div class="section-padding">
                <div class="section-container p-l-r">
                    <div class="row">
                        <div class="product-images col-lg-7 col-md-12 col-12">
                            <img class="vbc-box-detail-image" src="{{ $design->previewUrl() }}" alt="{{ $design->title }}">
                        </div>
                        <div class="product-info col-lg-5 col-md-12 col-12">
                            <h2 class="title">{{ $design->title }}</h2>
                            @if ($design->price_paise > 0)<p class="vbc-design-price">{{ $design->formattedPrice() }}</p>@endif
                            <p class="vbc-box-code">Design code: {{ $design->code }}</p>
                            <p class="vbc-box-category">
                                <a href="{{ route('designs.index', ['category' => $design->category->slug]) }}">{{ $design->category->fullName() }}</a>
                            </p>
                            @if ($design->description)<p class="vbc-box-description" style="white-space: pre-line">{{ $design->description }}</p>@endif
                            @if ($design->specifications)<p class="vbc-box-description" style="white-space: pre-line">{{ $design->specifications }}</p>@endif
                            <a class="button vbc-solid-button" href="{{ route('contact', ['about' => "{$design->title} ({$design->code})"]) }}#contact-form">Enquire about this design</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($related->isNotEmpty())
            <div class="product-related">
                <div class="section-padding">
                    <div class="section-container p-l-r">
                        <h3 class="vbc-box-related-title">More in {{ $design->category->name }}</h3>
                        <div class="products-list grid">
                            <div class="row">
                                @foreach ($related as $item)
                                    <div class="col-lg-3 col-md-4 col-sm-6">@include('site.designs.card', ['design' => $item])</div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
