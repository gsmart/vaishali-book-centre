<div class="products-entry clearfix product-wapper">
    <div class="products-thumb">
        <div class="product-thumb-hover">
            <a href="{{ route('designs.show', $design->slug) }}">
                <img width="600" height="600" src="{{ $design->previewUrl() }}" class="post-image" alt="{{ $design->title }}" loading="lazy">
            </a>
        </div>
    </div>
    <div class="products-content">
        <div class="contents text-center">
            <h3 class="product-title"><a href="{{ route('designs.show', $design->slug) }}">{{ $design->title }}</a></h3>
            @if ($design->price_paise > 0)<span class="price">{{ $design->formattedPrice() }}</span>@endif
        </div>
    </div>
</div>
