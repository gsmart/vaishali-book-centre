@extends('layouts.site')

@section('title', 'Vaishali Book Centre | Jewellery Catalogues, Packaging & Fine Jewellery')
@section('body_class', 'home home-2 title-2')
@section('header_class', 'header-v2')

@push('styles')
    <link rel="stylesheet" href="{{ App\Support\Asset::url('css/pages/home.css') }}" type="text/css">
@endpush

@section('content')
<section class="section">
	<div class="block block-sliders layout-2 auto-height nav-left color-white vbc-reference-slider">
		<div class="slick-sliders" data-autoplay="true" data-dots="true" data-nav="true" data-columns4="1" data-columns3="1" data-columns2="1" data-columns1="1" data-columns1440="1" data-columns="1">
			<div class="item slick-slide">
				<div class="item-content">
					<div class="content-image">
						<img width="1920" height="1080" src="{{ asset('theme/media/slider/vbc_banner_1.webp') }}" alt="Image Slider">
					</div>
					<div class="item-info horizontal-start vertical-middle text-left">
						<div class="content">
							<div class="subtitle-slider">VAISHALI BOOK CENTRE</div>
							<h2 class="title-slider">Packaging That Makes an Impression</h2>
							<a class="button button-slider button-black" href="{{ route('boxes.index') }}">SHOP NOW</a>
						</div>
					</div>
				</div>
			</div>
			<div class="item slick-slide">
				<div class="item-content">
					<div class="content-image">
						<img width="1920" height="1080" src="{{ asset('theme/media/trending/01_jewellery_catalogue.jpg.webp') }}" alt="Image Slider">
					</div>
					<div class="item-info horizontal-start vertical-middle text-left">
						<div class="content">
							<div class="subtitle-slider">VAISHALI BOOK CENTRE</div>
							<h2 class="title-slider">A World of Jewellery Inspiration</h2>
							<a class="button button-slider button-black" href="{{ route('catalogue.index') }}">SHOP NOW</a>
						</div>
					</div>
				</div>
			</div>
			<div class="item slick-slide">
				<div class="item-content">
					<div class="content-image">
						<img width="1920" height="1080" src="{{ asset('theme/media/slider/vbc_banner_3.webp') }}" alt="Image Slider">
					</div>
					<div class="item-info horizontal-start vertical-middle text-left">
						<div class="content">
							<div class="subtitle-slider">VAISHALI BOOK CENTRE</div>
							<h2 class="title-slider">The Jewel Pitara</h2>
							<a class="button button-slider button-black" href="{{ route('boxes.index') }}">SHOP NOW</a>
						</div>
					</div>
				</div>
			</div>
			<div class="item slick-slide">
				<div class="item-content">
					<div class="content-image">
						<img width="1920" height="1080" src="{{ asset('theme/media/slider/vbc_banner_4.webp') }}" alt="Image Slider">
					</div>
					<div class="item-info horizontal-start vertical-middle text-left">
						<div class="content">
							<div class="subtitle-slider">VAISHALI BOOK CENTRE</div>
							<h2 class="title-slider">Every Design, Beautifully Presented</h2>
							<a class="button button-slider button-black" href="{{ route('catalogue.index') }}">SHOP NOW</a>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>

<section class="vbc-home-intro section section-padding">
	<div class="section-container">
		<h2>Where Jewellery Heritage Meets Digital Possibility.</h2>
		<p>Since 1987, Vaishali Book Centre has connected jewellers with design inspiration. Today, VBC 2.0 brings design discovery, digital solutions, packaging and fine jewellery together in one connected ecosystem.</p>
	</div>
</section>

<section class="vbc-home-features section section-padding">
	<div class="section-container">
	@foreach ([
		['The Jewel Pitara', 'Luxury begins before the reveal.', 'Explore packaging & display', route('boxes.index'), 'banner/vbc_packaging.jpg.webp', 'Luxury jewellery packaging and boxes'],
		['Vaishali Book Centre', 'Decades of inspiration. A new era of discovery.', 'Explore catalogues', route('catalogue.index'), 'trending/vbc_books_catalogue.webp', 'Jewellery catalogues'],
		['Aman Shah Fine Jewellery', 'Where imagination becomes timeless.', 'Explore fine jewellery', route('designs.index'), 'trending/03_fine_jewellery_display.jpg.webp', 'Fine jewellery collection'],
	] as [$title, $text, $button, $url, $image, $alt])
		<div class="vbc-home-feature">
			<div class="vbc-home-copy">
				<h2>{{ $title }}</h2>
				<p>{{ $text }}</p>
				<a class="button button-outline" href="{{ $url }}">{{ $button }}</a>
			</div>
			<a class="vbc-home-feature-image" href="{{ $url }}"><img width="600" height="600" loading="lazy" src="{{ asset('theme/media/'.$image) }}" alt="{{ $alt }}"></a>
		</div>
	@endforeach
	</div>
</section>

@if ($trending->isNotEmpty())
<section class="vbc-home-trending section section-padding">
	<div class="section-container">
		<h2>Trending Products</h2>
		<div class="vbc-home-trending-grid">
		@foreach ($trending as $product)
			<a href="{{ $product->url() }}"><img width="600" height="600" loading="lazy" src="{{ $product->previewUrl() }}" alt=""><span>{{ $product->displayName() }}</span></a>
		@endforeach
		</div>
	</div>
</section>
@endif

<section class="vbc-home-pitara section section-padding">
	<div class="section-container">
		<div class="vbc-home-copy">
			<span>The Jewel Pitara</span>
			<h2>The First Impression<br>Happens Before the Reveal.</h2>
			<p>Thoughtfully designed jewellery boxes, displays and packaging that elevate your collections and make every unboxing memorable.</p>
			<a class="button button-outline" href="{{ route('boxes.index') }}">Explore the Jewel Pitara</a>
		</div>
		<a class="vbc-home-pitara-image" href="{{ route('boxes.index') }}"><img width="600" height="450" loading="lazy" src="{{ asset('theme/media/trending/02_jewellery_packaging_boxes.jpg.webp') }}" alt="The Jewel Pitara jewellery display and packaging"></a>
	</div>
</section>
@endsection
