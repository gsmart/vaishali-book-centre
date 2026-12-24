{{-- From html/index2.html and html/page-about.html. The design hides the theme's demo search,
     account, wishlist and cart controls at every size, so they are left out here. --}}
<header id="site-header" class="site-header @yield('header_class', 'header-v1')">
    <div class="header-mobile">
        <div class="section-padding">
            <div class="section-container">
                <div class="row">
                    <div class="col-xl-4 col-lg-4 col-md-4 col-sm-3 col-3 header-left">
                        <div class="navbar-header">
                            <button type="button" id="show-megamenu" class="navbar-toggle" aria-label="Open menu"></button>
                        </div>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4 col-sm-6 col-6 header-center">
                        <div class="site-logo">
                            <a href="{{ route('home') }}"><img width="400" height="195" src="{{ asset('theme/media/logo.webp') }}" alt="Vaishali Book Centre"></a>
                        </div>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4 col-sm-3 col-3">@include('partials.site.account-button')</div>
                </div>
            </div>
        </div>
    </div>

    <div class="header-desktop">
        <div class="header-wrapper">
            @include('partials.site.account-button')
            <div class="section-padding">
                <div class="section-container large p-l-r">
                    <div class="row">
                        <div class="col-xl-8 col-lg-8 col-md-12 col-sm-12 col-12 header-center">
                            <div class="site-navigation left">
                                @include('partials.site.menu')
                            </div>
                            <div class="site-logo">
                                <a href="{{ route('home') }}"><img width="400" height="195" src="{{ asset('theme/media/logo.webp') }}" alt="Vaishali Book Centre"></a>
                            </div>
                            <div class="site-navigation right">
                                @include('partials.site.menu', ['only' => 'right'])
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
