@extends('layouts.site')

@section('title', "Design Showcase | Jewellery Designers' Gallery | Vaishali Book Centre")
@section('heading', 'Design Showcase')
@section('breadcrumb', "Designers' Gallery")

@push('styles')<link rel="stylesheet" href="{{ App\Support\Asset::url('css/pages/designers.css') }}">@endpush

@php
    $selects = [
        ['type', 'All jewellery', $categories->pluck('name', 'slug')],
        ['style', 'All styles', config('vbc.design_styles')],
        ['skill', 'All skills', config('vbc.designer_skills')],
    ];
@endphp

@section('content')
    <section class="section-padding vbc-designers">
        <div class="section-container p-l-r">
            <div class="vbc-designers-intro">
                <h2>Find the right designer for your next piece</h2>
                <p>See the work of independent jewellery designers. Tell us who you like, and VBC handles the introduction, the quote and the delivery.</p>
            </div>

            <form method="GET" class="vbc-box-filters">
                @foreach ($selects as [$name, $all, $options])
                    <select name="{{ $name }}" aria-label="{{ $all }}" onchange="this.form.submit()">
                        <option value="">{{ $all }}</option>
                        @foreach ($options as $value => $label)<option value="{{ $value }}" @selected($filters[$name] === $value)>{{ $label }}</option>@endforeach
                    </select>
                @endforeach
                <noscript><button type="submit" class="button">Show</button></noscript>
            </form>

            @if ($designers->isEmpty())
                <p class="vbc-box-empty">
                    @if (array_filter($filters))
                        No designer matches this yet. <a href="{{ route('designers.index') }}">Show all designers</a>
                    @else
                        Our first designers are joining soon.
                    @endif
                </p>
            @else
                <div class="vbc-designer-grid" data-infinite>
                    @foreach ($designers as $profile)@include('site.designers.card')@endforeach
                </div>
                @include('site.products.load-more', ['items' => $designers])
            @endif
        </div>
    </section>
@endsection
