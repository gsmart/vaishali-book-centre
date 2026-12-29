{{-- Product page from html/shop-details.html, shared by designs and catalogues.
     Needs $product, $related, $type ('design' or 'catalogue'); optional $category.
     Ends in an enquiry: there is no cart or payment yet. --}}
@php
    $gallery = $product->galleryUrls();
    $types = $product->designTypes->where('is_active', true);
    $specifications = $product->specificationRows();
    $showReviews = App\Enums\Feature::Reviews->isOpen();
    $reviews = $product->approvedReviews()->with('user')->latest('approved_at')->get();
    $average = (int) round($reviews->avg('rating'));
    $myReview = auth()->check() ? $product->reviews()->firstWhere('user_id', auth()->id()) : null;
@endphp
<div class="shop-details">
    <div class="product-top-info">
        <div class="section-padding">
            <div class="section-container p-l-r">
                <div class="row">
                    <div class="product-images col-lg-7 col-md-12 col-12">
                        @if (count($gallery) > 1)
                            <div class="row">
                                <div class="col-md-2">
                                    <div class="content-thumbnail-scroll">
                                        <div class="image-thumbnail slick-carousel slick-vertical" data-asnavfor=".image-additional" data-focusonselect="true" data-columns4="4" data-columns3="4" data-columns2="4" data-columns1="4" data-columns="5" data-nav="true" data-vertical="true" data-verticalswiping="true">
                                            @foreach ($gallery as $image)
                                                <div class="img-item slick-slide"><span class="img-thumbnail-scroll"><img width="600" height="600" src="{{ $image }}" alt="{{ $product->title }}, image {{ $loop->iteration }}"></span></div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-10">
                                    <div class="scroll-image main-image">
                                        <div class="image-additional slick-carousel" data-asnavfor=".image-thumbnail" data-fade="true" data-columns4="1" data-columns3="1" data-columns2="1" data-columns1="1" data-columns="1" data-nav="true">
                                            @foreach ($gallery as $image)
                                                <div class="img-item slick-slide"><img width="900" height="900" src="{{ $image }}" alt="{{ $product->title }}, image {{ $loop->iteration }}"></div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <img class="vbc-box-detail-image" src="{{ $gallery[0] }}" alt="{{ $product->title }}">
                        @endif
                    </div>
                    <div class="product-info col-lg-5 col-md-12 col-12">
                        <h2 class="title">{{ $product->title }}</h2>
                        @if ($product->price_paise > 0)<p class="vbc-design-price">{{ $product->formattedPrice() }}</p>@endif
                        @if ($showReviews && $reviews->isNotEmpty())
                            <a class="rating" href="#reviews" aria-label="{{ $average }} out of 5 stars">
                                <div class="star star-{{ $average }}"></div>
                                <div class="review-count">({{ $reviews->count() }} {{ Str::plural('review', $reviews->count()) }})</div>
                            </a>
                        @endif
                        <p class="vbc-box-code">Code: {{ $product->code }}</p>
                        @isset($category)
                            <p class="vbc-box-category"><a href="{{ route('designs.index', ['category' => $category->slug]) }}">{{ $category->fullName() }}</a></p>
                        @endisset
                        @isset($designer)
                            <p class="vbc-box-category">Designer: <a href="{{ $designer->url() }}">{{ $designer->publicName() }}</a></p>
                        @endisset
                        @if ($types->isNotEmpty())
                            <div class="vbc-formats">
                                <span class="vbc-formats-label">Available formats</span>
                                <ul>@foreach ($types as $designType)<li>{{ $designType->name }}</li>@endforeach</ul>
                            </div>
                        @endif
                        @if ($product instanceof App\Models\Design && $product->licence)
                            <p class="vbc-box-category">Rights: {{ $product->licence->label() }}. {{ $product->licence->description() }}</p>
                        @endif
                        @if ($product instanceof App\Models\Catalogue && App\Enums\Feature::DigitalLibrary->isOpen() && $product->digitalTitle?->isPublished())
                            <p class="vbc-box-category"><a href="{{ $product->digitalTitle->url() }}">Read this catalogue online</a></p>
                        @endif
                        <a class="button vbc-solid-button" href="{{ route('contact', ['about' => "{$product->title} ({$product->code})"]) }}#contact-form">Enquire now</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="product-tabs">
        <div class="section-padding">
            <div class="section-container p-l-r">
                <div class="product-tabs-wrap">
                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#description" role="tab">Description</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#additional-information" role="tab">Additional information</a></li>
                        @if ($showReviews)<li class="nav-item"><a class="nav-link" data-toggle="tab" href="#reviews" role="tab">Reviews ({{ $reviews->count() }})</a></li>@endif
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="description" role="tabpanel">
                            <p style="white-space: pre-line">{{ $product->description ?: 'Please contact us for more details.' }}</p>
                        </div>
                        <div class="tab-pane fade" id="additional-information" role="tabpanel">
                            <table class="product-attributes">
                                <tbody>
                                    <tr class="attribute-item"><th class="attribute-label">Code</th><td class="attribute-value">{{ $product->code }}</td></tr>
                                    @if ($types->isNotEmpty())
                                        <tr class="attribute-item"><th class="attribute-label">Formats</th><td class="attribute-value">{{ $types->pluck('name')->join(', ') }}</td></tr>
                                    @endif
                                    @foreach ($specifications as [$label, $value])
                                        <tr class="attribute-item"><th class="attribute-label">{{ $label }}</th><td class="attribute-value">{{ $value }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if ($showReviews)
                        <div class="tab-pane fade" id="reviews" role="tabpanel">
                            <div class="product-reviews">
                                @if (session('review_sent'))
                                    <div class="alert alert-success">Thank you. Your review will appear here once we have checked it.</div>
                                @endif
                                <div id="comments">
                                    <h2 class="reviews-title">{{ $reviews->isEmpty() ? 'No reviews yet' : $reviews->count().' '.Str::plural('review', $reviews->count()).' for '.$product->title }}</h2>
                                    <ol class="comment-list">
                                        @foreach ($reviews as $review)
                                            <li class="review">
                                                <div class="content-comment-container">
                                                    <div class="comment-container">
                                                        <span class="vbc-review-initial" aria-hidden="true">{{ Str::upper(Str::substr($review->user->name, 0, 1)) }}</span>
                                                        <div class="comment-text">
                                                            <div class="rating small" aria-label="{{ $review->rating }} out of 5 stars"><div class="star star-{{ $review->rating }}"></div></div>
                                                            <div class="review-author">{{ $review->user->name }}</div>
                                                            <div class="review-time">{{ $review->created_at->local('F j, Y') }}</div>
                                                        </div>
                                                    </div>
                                                    <div class="description"><p style="white-space: pre-line">{{ $review->comment }}</p></div>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                                <div id="review-form">
                                    @auth
                                        <span class="comment-reply-title">{{ $myReview ? 'Change your review' : 'Add a review' }}</span>
                                        <form action="{{ route('reviews.store', [$type, $product->id]) }}#reviews" method="post" class="vbc-review-form">
                                            @csrf
                                            @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                                            <fieldset class="vbc-stars">
                                                <legend>Your rating</legend>
                                                @foreach ([5, 4, 3, 2, 1] as $star)
                                                    <input type="radio" id="star-{{ $star }}" name="rating" value="{{ $star }}" @checked((int) old('rating', $myReview?->rating) === $star) required>
                                                    <label for="star-{{ $star }}" title="{{ $star }} out of 5"><span>{{ $star }} out of 5</span></label>
                                                @endforeach
                                            </fieldset>
                                            <textarea name="comment" rows="5" maxlength="2000" placeholder="Your review *" aria-label="Your review" required>{{ old('comment', $myReview?->comment) }}</textarea>
                                            <button type="submit" class="vbc-solid-button">Submit</button>
                                        </form>
                                    @else
                                        <p><a class="vbc-packaging-view-button" href="{{ route('login') }}" data-account-open="login">Log in to write a review</a></p>
                                    @endauth
                                </div>
                                <div class="clear"></div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($related->isNotEmpty())
        <div class="product-related">
            <div class="section-padding">
                <div class="section-container p-l-r">
                    <div class="block block-products">
                        <div class="block-title"><h2>Related Products</h2></div>
                        <div class="products-list grid">
                            <div class="row">
                                @foreach ($related as $item)
                                    <div class="col-lg-3 col-md-4 col-6">@include('site.products.card', ['product' => $item])</div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
