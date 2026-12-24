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
						<img width="1920" height="1080" src="{{ asset('theme/media/slider/vbc_banner_2.webp') }}" alt="Image Slider">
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
							<h2 class="title-slider">Elegance in Every Detail</h2>
							<a class="button button-slider button-black" href="{{ route('designs.index') }}">SHOP NOW</a>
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

							<section class="section section-padding m-b-70 vbc-intro-bg">
								<div class="section-container">
									<div class="block block-intro layout-2 text-center">
										<div class="block-widget-wrap">
											<div class="intro-image animation-horizontal">
											</div>
											<h2 class="intro-title">
											</h2>
											<div class="intro-text">
Bringing creativity and craftsmanship to the jewellery industry since 1987. From jewellery catalogues to premium packaging and fine jewellery, we bring every aspect of the jewellery world together under one family legacy.											</div>
										</div>
									</div>
								</div>	
							</section>

<section class="section section-padding m-b-70">
	<div class="section-container">
		<div class="block block-banners layout-3 banners-effect">
			<div class="block-widget-wrap">
				<div class="row">
					<div class="section-column left">
						<div class="section-column-inner">
							<div class="block-widget-banner layout-3 vbc-jewellery-packages-banner">
								<div class="bg-banner">
									<div class="banner-wrapper banners">
										<div class="banner-image">
											<a href="{{ route('catalogue.index') }}">
												<img width="527" height="737" src="{{ asset('theme/media/banner/vbc_catalogue.jpg.webp') }}" alt="Banner Image">
											</a>
										</div>
										<div class="banner-wrapper-infor">
											<div class="info">
												<div class="content">
													<h3 class="title-banner">Jewellery Catalogue</h3>
													<div class="banner-image-description">
												 		Explore jewellery catalogue designs, from single collections to complete books.
													</div>
													<a class="button button-outline" href="{{ route('catalogue.index') }}">VIEW ALL</a>
												</div>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
					<div class="section-column right">
						<div class="section-column-inner">
							<div class="block-widget-banner layout-3">
								<div class="bg-banner">
									<div class="banner-wrapper banners">
										<div class="banner-image">
											<a href="{{ route('designs.index') }}">
												<img width="527" height="600" src="{{ asset('theme/media/banner/vbc_fine_jewel.jpg.webp') }}" alt="Banner Image">
											</a>
										</div>
										<div class="banner-wrapper-infor">
											<div class="info">
												<div class="content">
													<h3 class="title-banner">Jewel Designs</h3>
													<div class="banner-image-description">
														Browse our jewellery designs by category.
													</div>
													<a class="button button-outline" href="{{ route('designs.index') }}">VIEW ALL</a>
												</div>
											</div>
										</div>
									</div>
								</div>
							</div>
							<div class="block-widget-banner layout-3">
								<div class="bg-banner">
									<div class="banner-wrapper banners">
										<div class="banner-image">
											<a href="{{ route('boxes.index') }}">
												<img width="411" height="438" src="{{ asset('theme/media/banner/vbc_packaging.jpg.webp') }}" alt="Banner Image">
											</a>
										</div>
										<div class="banner-wrapper-infor" style="top:calc(50% - 20px) !important; bottom:auto !important; transform:translateY(-50%) !important;">
											<div class="info">
												<div class="content">
													<h3 class="title-banner">Jewellery Boxes</h3>
													<div class="banner-image-description">
														Boxes and packaging made to present every piece at its best.
													</div>
													<a class="button button-outline" href="{{ route('boxes.index') }}">VIEW ALL</a>
												</div>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>

@if ($trending->isNotEmpty())
<section id="vbc-trending-products" class="section section-padding background-img bg-img-3 p-t-60 p-b-70 m-b-70">
	<div class="section-container">
		<div class="block block-products layout-2 slider">
			<div class="block-widget-wrap">
				<div class="block-title"><h2>Trending Products</h2></div>
				<div class="block-content">
					<div class="content-product-list slick-wrap">
						<div class="slick-sliders products-list grid" data-slidestoscroll="true" data-dots="false" data-nav="1" data-columns4="1" data-columns3="2" data-columns2="2" data-columns1="3" data-columns1440="4" data-columns="4">
						@foreach ($trending as $item)
							<div class="item-product slick-slide">
								<div class="items">
									<div class="products-entry clearfix product-wapper">
										<div class="products-thumb">
											<div class="product-thumb-hover">
												<a href="{{ $item['url'] }}">
													<img width="600" height="600" src="{{ $item['image'] }}" class="post-image" alt="{{ $item['name'] }}">
												</a>
											</div>
										</div>
										<div class="products-content">
											<div class="contents">
												<h3 class="product-title"><a href="{{ $item['url'] }}">{{ $item['name'] }}</a></h3>
											</div>
										</div>
									</div>
								</div>
							</div>
						@endforeach
					</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>
@endif

							<section class="section section-padding m-b-70 vbc-about-intro-bg">
								<div class="section-container">
									<div class="block block-intro layout-3">
										<div class="block-widget-wrap">
											<div class="row">
												<div class="section-column left">
													<div class="intro-wrap">
														<h2 class="intro-title">Creating Impressions That Last</h2>
														<div class="intro-item">
															In the jewellery business, presentation is just as important as the product itself. At Vaishali Book Centre, we bring together thoughtfully curated jewellery catalogues and premium packaging solutions that help jewellers present their collections with distinction.
														</div>
														<div class="intro-item">
From beautifully designed catalogues that showcase every detail to elegant jewellery boxes and customised packaging that enhance the unboxing experience, we understand what makes a lasting impression. 
														</div>
														<div class="intro-btn">
															<a href="{{ route('about') }}" class="button button-outline animation-horizontal">Read more</a>
														</div>
													</div>
												</div>
												<div class="section-column right animation-horizontal hover-opacity">
													<img width="690" height="498" src="{{ asset('theme/media/banner/about_us_vbc.webp') }}" alt="intro">
												</div>
											</div>
										</div>
									</div>
								</div>
							</section>

@if ($categories->isNotEmpty())
<section class="section section-padding top-border p-t-70 m-b-70">
	<div class="section-container">
		<div class="block block-product-cats slider round-border">
			<div class="block-widget-wrap">
				<div class="block-title"><h2>Top Categories</h2></div>
				<div class="block-content">
					<div class="product-cats-list slick-wrap">
						<div class="slick-sliders content-category" data-dots="0" data-slidestoscroll="true" data-nav="1" data-columns4="2" data-columns3="3" data-columns2="3" data-columns1="5" data-columns1440="5" data-columns="5">
						@foreach ($categories as $category)
							<div class="item item-product-cat slick-slide">
								<div class="item-product-cat-content">
									<a href="{{ route('designs.index', ['category' => $category->slug]) }}">
										<div class="item-image animation-horizontal">
											<img width="258" height="258" src="{{ $category->cover }}" alt="{{ $category->name }}">
										</div>
									</a>
									<div class="product-cat-content-info">
										<h2 class="item-title">
											<a href="{{ route('designs.index', ['category' => $category->slug]) }}">{{ $category->name }}</a>
										</h2>
									</div>
								</div>
							</div>
						@endforeach
					</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>
@endif

{{-- The design's testimonials section holds theme placeholder quotes. Add it back here once there are real client quotes. --}}
@endsection
