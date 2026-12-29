@extends('layouts.site')

@section('title', $profile->publicName()." | Jewellery Designers' Gallery | Vaishali Book Centre")
@section('heading', $profile->publicName())
@section('breadcrumb')
    <a href="{{ route('designers.index') }}">Designers' Gallery</a><span class="delimiter"></span>{{ $profile->publicName() }}
@endsection

@push('styles')<link rel="stylesheet" href="{{ App\Support\Asset::url('css/pages/designers.css') }}">@endpush

@php
    $facts = array_filter([
        'Experience' => $profile->experience_years ? $profile->experience_years.' '.Str::plural('year', $profile->experience_years) : null,
        'Skills' => implode(', ', $profile->skillLabels()),
        'Styles' => implode(', ', $profile->styleLabels()),
        'Jewellery' => $categories->pluck('name')->join(', '),
        'Kinds of work' => $profile->project_types,
        'Price range' => $profile->priceRange(),
    ]);
@endphp

@section('content')
    <section class="section-padding vbc-designers">
        <div class="section-container p-l-r">
            <div class="vbc-designer-page">
                <aside>
                    <h2>{{ $profile->specialisation }}</h2>
                    @if ($profile->is_demo)<p><span class="vbc-demo">Demo profile, visible to the VBC team only</span></p>@endif
                    <p class="vbc-designer-about">{{ $profile->about }}</p>
                    <dl>@foreach ($facts as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
                    <a class="button vbc-solid-button" href="{{ App\Enums\Feature::DesignStudio->isOpen() ? route('design-studio', ['designer' => $profile->slug()]).'#studio-form' : route('contact', ['about' => "a design by {$profile->code()}"]).'#contact-form' }}">Request a design</a>
                </aside>
                <div class="vbc-designer-portfolio">
                    @foreach ($profile->photoUrls() as $url)
                        <img src="{{ $url }}" width="800" height="800" @if (! $loop->first) loading="lazy" @endif alt="Work by {{ $profile->publicName() }}, photo {{ $loop->iteration }}">
                    @endforeach
                </div>
            </div>

            @if ($designs->isNotEmpty())
                <div class="block block-products vbc-designer-designs">
                    <div class="block-title"><h2>In the Design Vault</h2></div>
                    <div class="products-list grid"><div class="row">
                        @foreach ($designs as $design)<div class="col-lg-3 col-md-4 col-6">@include('site.products.card', ['product' => $design])</div>@endforeach
                    </div></div>
                </div>
            @endif
        </div>
    </section>
@endsection
