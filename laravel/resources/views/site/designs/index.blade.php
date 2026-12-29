{{-- From html/shop-grid-left.html. The theme's demo filters, cart and wishlist buttons are left out. --}}
@extends('layouts.site')

@section('title', ($category?->name ?? $section).' | Vaishali Book Centre')
@section('heading', $category?->name ?? $section)
@section('breadcrumb')
    @if ($category)
        <a href="{{ route('designs.index') }}">{{ $section }}</a><span class="delimiter"></span>{{ $category->name }}
    @else
        {{ $section }}
    @endif
@endsection

@section('content')
    <div class="section-padding">
        <div class="section-container p-l-r">
            <div class="row">
                <div class="col-xl-3 col-lg-3 col-md-12 col-12 sidebar left-sidebar md-b-50 p-t-10">
                    <div class="block block-product-cats vbc-design-sidebar">
                        <div class="block-title"><h2>Categories</h2></div>
                        <div class="block-content">
                            <div class="product-cats-list">
                                <ul>
                                    <li @class(['current' => ! $category])><a href="{{ route('designs.index') }}">All designs</a></li>
                                    @foreach ($categories as $option)
                                        <li @class(['current' => $category?->id === $option->id])>
                                            <a href="{{ route('designs.index', ['category' => $option->slug]) }}">{{ $option->name }} <span class="count">{{ $option->designs_count }}</span></a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-9 col-lg-9 col-md-12 col-12">
                    <form method="GET" class="vbc-box-filters">
                        @if ($category)<input type="hidden" name="category" value="{{ $category->slug }}">@endif
                        <input type="search" name="q" value="{{ $term }}" placeholder="Search by name or code" aria-label="Search designs">
                        <button type="submit" class="button">Search</button>
                    </form>

                    @if ($designs->isEmpty())
                        <p class="vbc-box-empty">{{ $term || $category ? 'No designs match your search yet.' : 'Our jewellery designs are coming soon.' }}</p>
                    @else
                        <div class="products-list grid">
                            <div class="row" data-infinite>
                                @foreach ($designs as $design)
                                    <div class="col-xl-4 col-lg-4 col-md-4 col-sm-6">
                                        @include('site.products.card', ['product' => $design])
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @include('site.products.load-more', ['items' => $designs])
                    @endif
                    @if ($membersOnly)
                        <p class="vbc-box-empty">{{ $membersOnly }} more {{ Str::plural('design', $membersOnly) }} for members. <a href="{{ route('subscription') }}">See the plans</a></p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
