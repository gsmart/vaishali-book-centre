<div class="products-entry clearfix product-wapper">
    <div class="products-thumb">
        <div class="product-thumb-hover">
            <a href="{{ $product->url() }}">
                <img width="600" height="600" src="{{ $product->previewUrl() }}" class="post-image" alt="{{ $product->title }}" loading="lazy">
            </a>
        </div>
    </div>
    <div class="products-content">
        <div class="contents text-center">
            <h3 class="product-title"><a href="{{ $product->url() }}">{{ $product->title }}</a></h3>
            @if ($product->price_paise > 0)<span class="price">{{ $product->formattedPrice() }}</span>@endif
        </div>
    </div>
</div>
