<div class="products-entry clearfix product-wapper vbc-title-card">
    <a class="vbc-title-cover" href="{{ $title->is_free ? route('digital.read', $title) : $title->url() }}"><img src="{{ $title->coverUrl() }}" alt="" loading="lazy" width="350" height="480"></a>
    <div class="products-content text-center">
        <h3 class="product-title"><a href="{{ $title->is_free ? route('digital.read', $title) : $title->url() }}">{{ $title->title }}</a></h3>
        @if ($title->edition)<p>{{ $title->edition }}</p>@endif
        <span class="price">{{ $title->is_free ? 'Read free' : App\Support\Money::format($title->price_paise).' for '.$title->months.' '.Str::plural('month', $title->months) }}</span>
        @if ($title->is_demo)<span class="vbc-demo">Demo</span>@endif
    </div>
</div>
