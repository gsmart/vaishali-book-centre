@extends('layouts.site')

@section('title', 'Jewellery Packaging & Boxes | Vaishali Book Centre')
@section('heading', $category ? $category->name : 'Packaging & Boxes')
@section('breadcrumb')
    @if ($category)
        <a href="{{ route('boxes.index') }}">Packaging &amp; Boxes</a><span class="delimiter"></span>{{ $category->name }}
    @else
        Packaging &amp; Boxes
    @endif
@endsection

@section('content')
    <section class="vbc-packaging-intro">
        <div class="vbc-packaging-intro-inner">
            <span class="vbc-packaging-intro-kicker">OUR PACKAGING COLLECTION</span>
            <h2>Packaging That Makes an Impression</h2>
            <p>Discover thoughtfully designed jewellery boxes and packaging, created to protect every piece and make every presentation feel special. Explore our collection below.</p>
        </div>
    </section>

    <section class="section section-padding vbc-packaging-gallery">
        <div class="section-container">
            <form method="GET" class="vbc-box-filters">
                <select name="category" onchange="this.form.submit()">
                    <option value="">All boxes</option>
                    @foreach ($categories as $option)
                        <option value="{{ $option->slug }}" @selected($category?->id === $option->id)>{{ $option->name }}</option>
                    @endforeach
                </select>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search by name or code">
                <button type="submit" class="button">Search</button>
            </form>

            @if ($boxes->isEmpty())
                <p class="vbc-box-empty">No boxes match your search yet.</p>
            @else
                <div class="vbc-packaging-product-grid">
                    @foreach ($boxes as $box)
                        <article class="vbc-packaging-product-card">
                            <a class="vbc-packaging-product-image" href="{{ route('boxes.show', $box) }}">
                                <img src="{{ $box->image ? Storage::disk(config('filesystems.uploads'))->url($box->image) : asset('theme/media/product/jewellery01.webp') }}" alt="{{ $box->name }}" loading="lazy">
                            </a>
                            <div class="vbc-box-card-name">{{ $box->name }}</div>
                            <a class="vbc-packaging-view-button" href="{{ route('boxes.show', $box) }}">VIEW DETAILS</a>
                        </article>
                    @endforeach
                </div>

                <div class="vbc-box-pagination">{{ $boxes->links() }}</div>
            @endif
        </div>
    </section>
@endsection
