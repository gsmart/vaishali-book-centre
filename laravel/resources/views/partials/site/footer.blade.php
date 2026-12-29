{{-- From html/page-about.html, with the theme's demo address, links and payment logos replaced. --}}
<footer id="site-footer" class="site-footer background four-columns m-t-0">
    <div class="footer">
        <div class="section-padding">
            <div class="section-container">
                <div class="block-widget-wrap">
                    <div class="row">
                        <div class="col-lg-3 col-md-6 column-1">
                            <div class="block block-menu m-b-20">
                                <h2 class="block-title">Contact Us</h2>
                                <div class="block-content">
                                    <ul class="vbc-footer-contact">
                                        <li><span>Shop:</span> {{ config('vbc.address') }}</li>
                                        <li><span>Tel:</span> <a href="tel:{{ str_replace(' ', '', config('vbc.phone')) }}">{{ config('vbc.phone') }}</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 column-2">
                            <div class="block block-menu">
                                <h2 class="block-title">Explore</h2>
                                <div class="block-content">
                                    <ul>
                                        <li><a href="{{ route('catalogue.index') }}">Catalogue</a></li>
                                        <li><a href="{{ route('boxes.index') }}">Jewel Pitara</a></li>
                                        @if (App\Enums\Feature::DesignersGallery->isListed())
                                            <li><a href="{{ route('designers.index') }}">Designers' Gallery</a></li>
                                        @else
                                            <li><a href="{{ route('designs.index') }}">Jewel Designs</a></li>
                                        @endif
                                        <li><a href="{{ route('photography') }}">Photography</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 column-3">
                            <div class="block block-menu">
                                <h2 class="block-title">About Us</h2>
                                <div class="block-content">
                                    <ul>
                                        <li><a href="{{ route('about') }}">About Us</a></li>
                                        <li><a href="{{ route('contact') }}">Contact Us</a></li>
                                        @auth
                                            <li><a href="{{ route('dashboard') }}">My Account</a></li>
                                        @else
                                            <li><a href="{{ route('login') }}">Login</a></li>
                                            @if (App\Enums\LoginArea::Customer->isOpenForRegistration())<li><a href="{{ route('register') }}">Register</a></li>@endif
                                            <li><a href="{{ route('designer.login') }}">Designer login</a></li>
                                        @endauth
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 column-4">
                            @if ($footerCategories->isNotEmpty())
                                <div class="block block-menu">
                                    <h2 class="block-title">Jewellery</h2>
                                    <div class="block-content">
                                        <ul>
                                            @foreach ($footerCategories as $footerCategory)
                                                <li><a href="{{ route('designs.index', ['category' => $footerCategory->slug]) }}">{{ $footerCategory->name }}</a></li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="section-padding">
            <div class="section-container">
                <p class="copyright">Copyright &copy; {{ date('Y') }} Vaishali Book Centre. All rights reserved.</p>
            </div>
        </div>
    </div>
</footer>
