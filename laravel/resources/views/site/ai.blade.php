@extends('layouts.site')

@section('title', 'AI Brand Videos | Vaishali Book Centre')

@push('styles')
    <link rel="stylesheet" href="{{ App\Support\Asset::url('css/pages/ai.css') }}" type="text/css">
@endpush

@php
    // The section keeps its plain background until the photo is in html/media/banner.
    $photo = fn (string $file) => is_file(public_path("theme/media/banner/{$file}"))
        ? "--vbc-ai-photo: url('".asset("theme/media/banner/{$file}")."')" : '';
    $subscribe = fn (string $plan) => route('contact', ['about' => "AI Brand Videos, {$plan}"]).'#contact-form';
@endphp

@section('content')
<div class="vbc-ai-page">
	<section class="vbc-ai-hero" style="{{ $photo('ai-brand-videos-model.webp') }}">
		<div class="vbc-ai-hero-content">
			<div class="vbc-ai-hero-copy">
				<h1>Your Jewellery. <em>In Motion.</em></h1>
				<p>AI-powered promotional films for the jewellery industry.</p>
				<div class="vbc-ai-actions">
					<a class="vbc-ai-btn" href="#ai-films">View Films</a>
					<a class="vbc-ai-btn" href="#ai-plans">Explore Packages</a>
				</div>
			</div>
		</div>
	</section>

	<section class="vbc-ai-intro vbc-ai-container">
		<h2>From Products to Powerful Stories</h2>
		<p>We create high-impact jewellery campaigns that bring your designs to life through cinematic, AI-powered films.</p>
	</section>

	{{-- The design has play buttons on these cards. Add them back when there are films to play. --}}
	<section class="vbc-ai-films vbc-ai-container" id="ai-films">
		<div class="vbc-ai-section-title"><h2>Experience the Possibilities</h2></div>
		<div class="vbc-ai-film-grid">
		@foreach ([
			['Product Films', 'jewellery-1.webp'],
			['Collection Launches', 'jewellery-3.webp'],
			['Brand Campaigns', 'vbc_fine_jewel.jpg.webp'],
		] as [$name, $image])
			<figure class="vbc-ai-film-card">
				<div class="vbc-ai-film-image"><img loading="lazy" src="{{ asset('theme/media/banner/'.$image) }}" alt=""></div>
				<figcaption>{{ $name }}</figcaption>
			</figure>
		@endforeach
		</div>
	</section>

	<section class="vbc-ai-benefits">
		<div class="vbc-ai-container vbc-ai-benefit-grid">
			<div class="vbc-ai-benefit">Elevated<br>Presentation</div>
			<div class="vbc-ai-benefit">Creative<br>Flexibility</div>
			<div class="vbc-ai-benefit">Digital-Ready<br>Content</div>
			<div class="vbc-ai-benefit">Consistent<br>Marketing</div>
		</div>
	</section>

	<section class="vbc-ai-steps vbc-ai-container">
		<div class="vbc-ai-section-title"><h2>How It Works</h2></div>
		<div class="vbc-ai-step-grid">
		@foreach (['Choose a Plan', 'Share Your Assets', 'Approve Concept', 'Receive Your Films'] as $step)
			<div class="vbc-ai-step"><strong>0{{ $loop->iteration }}</strong><span>{{ $step }}</span></div>
		@endforeach
		</div>
	</section>

	{{-- The design also has Quarterly and Yearly tabs. Add them when those prices are known. --}}
	<section class="vbc-ai-plans" id="ai-plans">
		<div class="vbc-ai-container">
			<h2>Choose Your Creative Plan</h2>
			<div class="vbc-ai-periods"><span class="active">Monthly</span></div>
			<div class="vbc-ai-plan-grid">
			@foreach ([['The Spark', '₹15,000', 2], ['The Aura', '₹21,000', 3], ['The Signature', '₹31,000', 5], ['The Icon', '₹47,000', 8]] as [$plan, $price, $videos])
				<article class="vbc-ai-plan">
					<h3>{{ $plan }}</h3>
					<div class="vbc-ai-price">{{ $price }}</div>
					<p>{{ $videos }} videos / month</p>
					<p class="vbc-ai-duration">Up to 30 sec</p>
					<a class="vbc-ai-btn" href="{{ $subscribe("{$plan} ({$price} / month)") }}">Subscribe Now</a>
				</article>
			@endforeach
			</div>
		</div>
	</section>

	<section class="vbc-ai-campaign" style="{{ $photo('ai_campaign_edit.webp') }}">
		<div class="vbc-ai-campaign-copy">
			<div>
				<h2>The Campaign Edit</h2>
				<div class="vbc-ai-campaign-price">₹35,000 / month</div>
				<p>3 flagship films + 4 short edits</p>
				<a class="vbc-ai-btn" href="{{ $subscribe('The Campaign Edit (₹35,000 / month)') }}">Subscribe Now</a>
			</div>
		</div>
	</section>

	<section class="vbc-ai-included">
		<h2>Included in Every Plan</h2>
		<p>Concept &amp; script &nbsp;•&nbsp; AI visuals &amp; voiceover &nbsp;•&nbsp; Full HD &nbsp;•&nbsp; 1 revision &nbsp;•&nbsp; Commercial usage rights</p>
		<div class="vbc-ai-partner">Creative Production Partner – Adrin Studios</div>
		<img class="vbc-ai-logo" src="{{ asset('theme/media/logo.webp') }}" alt="Vaishali Book Centre">
	</section>
</div>
@endsection
