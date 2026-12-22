<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
	<head>
		<meta charset="UTF-8">
		<meta http-equiv="X-UA-Compatible" content="IE=edge">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<meta name="csrf-token" content="{{ csrf_token() }}">
		<title>@yield('title', 'Vaishali Book Centre')</title>
		{{-- Theme files are copied from ../html by `php artisan theme:publish`. --}}
		@include('partials.site.head-links')
		<link rel="stylesheet" href="{{ asset('css/site.css') }}" type="text/css">
		@stack('styles')
	</head>
	<body class="page">
		<div id="page" class="hfeed page-wrapper">
			@include('partials.site.header')

			<div id="site-main" class="site-main">
				<div id="main-content" class="main-content">
					<div id="primary" class="content-area">
						<div id="title" class="page-title">
							<div class="section-container">
								<div class="content-title-heading">
									<h1 class="text-title-heading">@yield('heading')</h1>
								</div>
								<div class="breadcrumbs">
									<a href="{{ url('/') }}">Home</a><span class="delimiter"></span>@yield('breadcrumb')
								</div>
							</div>
						</div>

						<div id="content" class="site-content" role="main">
							@yield('content')
						</div>
					</div>
				</div>
			</div>

			@include('partials.site.footer')
		</div>
		@include('partials.site.scripts')
		@stack('scripts')
	</body>
</html>
