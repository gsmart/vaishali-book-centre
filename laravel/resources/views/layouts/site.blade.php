<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<meta name="csrf-token" content="{{ csrf_token() }}">
		<title>@yield('title', 'Vaishali Book Centre')</title>
		{{-- Theme files are copied from ../html by `php artisan theme:publish`. --}}
		@include('partials.site.head-links')
		<link rel="stylesheet" href="{{ App\Support\Asset::url('css/site.css') }}" type="text/css">
		@stack('styles')
	</head>
	<body class="@yield('body_class', 'page')">
		<div id="page" class="hfeed page-wrapper">
			@include('partials.site.header')

			<div id="site-main" class="site-main">
				<div id="main-content" class="main-content">
					<div id="primary" class="content-area">
						@hasSection('heading')
							<div id="title" class="page-title" @hasSection('banner') style="--vbc-banner: url('@yield('banner')')" @endif>
								<div class="section-container">
									<div class="content-title-heading">
										<h1 class="text-title-heading">@yield('heading')</h1>
									</div>
									<div class="breadcrumbs">
										<a href="{{ route('home') }}">Home</a><span class="delimiter"></span>@yield('breadcrumb')
									</div>
								</div>
							</div>
						@endif

						<div id="content" class="site-content" role="main">
							@yield('content')
						</div>
					</div>
				</div>
			</div>

			@include('partials.site.footer')
		</div>

		@include('partials.site.account-popup')
		<div class="back-top button-show">
			<i class="arrow_carrot-up"></i>
		</div>
		@include('partials.site.scripts')
		<script src="{{ App\Support\Asset::url('js/site.js') }}"></script>
		@stack('scripts')
	</body>
</html>
