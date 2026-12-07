@extends('layouts.app')

@section('title', $product->meta_title ?: $product->name)
@section('meta_description', $product->meta_description ?: Str::limit(strip_tags($product->short_description ?: $product->description), 155))
@section('og_image', $product->primary_image_url)

@php
    $images = $product->images->isNotEmpty()
        ? $product->images->map(fn ($img) => ['url' => $img->url, 'alt' => $img->alt_text ?: $product->name])
        : collect([['url' => $product->primary_image_url, 'alt' => $product->name]]);

    $variants = $product->variants;
    $hasSizes = $variants->isNotEmpty();
    $inStockSizes = $variants->where('stock_quantity', '>', 0);
    $soldOut = $hasSizes ? $inStockSizes->isEmpty() : (int) $product->stock_quantity <= 0;
    $lowStock = ! $hasSizes && ! $soldOut && (int) $product->stock_quantity <= 3;

    $inWishlist = in_array($product->id, $wishlistIds ?? []);
    $threshold = \App\Support\DeliveryFee::threshold();
    $fee = \App\Support\DeliveryFee::baseFee();
    $qualifiesFree = $product->effective_price >= $threshold;
@endphp

@push('styles')
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'image' => $images->pluck('url')->all(),
        'description' => strip_tags($product->description ?? $product->short_description ?? ''),
        'sku' => $product->sku,
        'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand] : null,
        'offers' => [
            '@type' => 'Offer',
            'priceCurrency' => 'LKR',
            'price' => number_format($product->effective_price, 2, '.', ''),
            'availability' => $soldOut ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
            'url' => url()->current(),
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
    </script>
@endpush

@section('content')
<div class="container pe-pdp">

    <nav class="pe-crumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a>
        @foreach($trail as $crumb)
            <span aria-hidden="true">/</span>
            <a href="{{ route('category.show', $crumb->slug) }}">{{ $crumb->name }}</a>
        @endforeach
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ $product->name }}</span>
    </nav>

    <div class="pe-pdp__grid">
        {{-- ============================ GALLERY ============================ --}}
        <div class="pe-gallery" data-gallery>
            @if($images->count() > 1)
                <div class="pe-gallery__thumbs" role="tablist" aria-label="Product images">
                    @foreach($images as $i => $image)
                        <button type="button" class="pe-gallery__thumb {{ $i === 0 ? 'is-active' : '' }}" data-gallery-thumb="{{ $i }}"
                                role="tab" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" aria-label="Show image {{ $i + 1 }} of {{ $images->count() }}">
                            <img src="{{ $image['url'] }}" alt="" width="96" height="96" loading="lazy" decoding="async">
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="pe-gallery__stage">
                @if($product->discount_percent)
                    <span class="pe-card__flag pe-card__flag--sale pe-gallery__flag">−{{ $product->discount_percent }}%</span>
                @elseif($product->is_new_arrival)
                    <span class="pe-card__flag pe-gallery__flag">New</span>
                @endif
                <ul class="pe-gallery__track" data-gallery-track>
                    @foreach($images as $i => $image)
                        <li class="pe-gallery__slide">
                            <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" width="1200" height="1200"
                                 loading="{{ $i === 0 ? 'eager' : 'lazy' }}" @if($i === 0) fetchpriority="high" @endif decoding="async">
                        </li>
                    @endforeach
                </ul>
                @if($images->count() > 1)
                    <div class="pe-gallery__dots" aria-hidden="true">
                        @foreach($images as $i => $image)
                            <span class="{{ $i === 0 ? 'is-active' : '' }}"></span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- ============================ BUY BOX ============================ --}}
        <div class="pe-buy">
            <div class="pe-buy__top">
                @if($product->brand)
                    <a href="{{ route('categories', ['brand' => $product->brand]) }}" class="pe-buy__brand">{{ $product->brand }}</a>
                @endif
                <button type="button" class="pe-icon-btn pe-buy__share" data-share data-share-title="{{ $product->name }}" aria-label="Share this product">
                    <span class="material-symbols-outlined" aria-hidden="true">ios_share</span>
                </button>
            </div>

            <h1 class="pe-buy__title">{{ $product->name }}</h1>

            @if($reviewCount > 0)
                <a href="#reviews" class="pe-buy__rating">
                    <span class="product-stars" style="--rating: {{ $averageRating }};" aria-hidden="true">★★★★★</span>
                    {{ number_format($averageRating, 1) }} · {{ $reviewCount }} {{ Str::plural('review', $reviewCount) }}
                </a>
            @endif

            <p class="pe-buy__price">
                @if($product->is_on_sale)
                    <span class="pe-buy__now pe-buy__now--sale">{{ money($product->sale_price) }}</span>
                    <s class="pe-buy__was">{{ money($product->price) }}</s>
                    <span class="pe-buy__save">Save {{ $product->discount_percent }}%</span>
                @else
                    <span class="pe-buy__now">{{ money($product->price) }}</span>
                @endif
            </p>

            @if($product->short_description)
                <p class="pe-buy__lede">{{ $product->short_description }}</p>
            @endif

            <form method="POST" action="{{ route('cart.add') }}" class="pe-buy__form" data-buy-form>
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="quantity" value="1">

                @if($hasSizes)
                    <fieldset class="pe-sizes" data-size-picker>
                        <legend class="pe-sizes__legend">
                            Size: <strong data-size-current>{{ $inStockSizes->count() === 1 ? $inStockSizes->first()->size : 'choose one' }}</strong>
                        </legend>
                        <div class="pe-sizes__grid">
                            @foreach($variants as $variant)
                                @php $out = $variant->stock_quantity <= 0; @endphp
                                <label class="pe-size {{ $out ? 'is-out' : '' }}">
                                    <input type="radio" name="variant_id" value="{{ $variant->id }}" required
                                           data-size-label="{{ $variant->size }}{{ $variant->color ? ' · ' . $variant->color : '' }}"
                                           @disabled($out)
                                           @checked($inStockSizes->count() === 1 && ! $out)>
                                    <span>
                                        {{ $variant->size }}{{ $variant->color ? ' · ' . $variant->color : '' }}
                                        @if($variant->price_adjustment > 0)<small>+{{ money($variant->price_adjustment) }}</small>@endif
                                        @if($out)<span class="sr-only">(sold out)</span>@endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p class="pe-sizes__hint" data-size-hint hidden>Please choose a size first.</p>
                    </fieldset>
                @endif

                @if($lowStock)
                    <p class="pe-buy__stock">Only {{ (int) $product->stock_quantity }} left</p>
                @endif

                @if($soldOut)
                    <button type="button" class="pe-btn pe-btn--block pe-btn--disabled" disabled>Sold out</button>
                @else
                    <button type="submit" name="buy_now" value="1" class="pe-btn pe-btn--ink pe-btn--block">
                        <span class="material-symbols-outlined" aria-hidden="true">bolt</span> Buy it now
                    </button>
                    <div class="pe-buy__row">
                        <button type="submit" class="pe-btn pe-btn--line pe-btn--block">
                            <span class="material-symbols-outlined" aria-hidden="true">shopping_bag</span> Add to bag
                        </button>
                        <button type="button"
                                class="pe-btn pe-btn--line pe-buy__wish {{ $inWishlist ? 'is-active' : '' }}"
                                onclick="@auth toggleWishlist({{ $product->id }}) @else window.location.href='{{ route('login') }}' @endauth"
                                aria-pressed="{{ $inWishlist ? 'true' : 'false' }}"
                                aria-label="Save to wishlist">
                            <span class="material-symbols-outlined" aria-hidden="true">{{ $inWishlist ? 'favorite' : 'favorite_border' }}</span>
                        </button>
                    </div>
                @endif
            </form>

            {{-- Delivery, payment and returns, said once. --}}
            <div class="pe-ship">
                <div class="pe-ship__row">
                    <span class="material-symbols-outlined" aria-hidden="true">local_shipping</span>
                    <div>
                        <strong>Islandwide delivery</strong>
                        <span>{{ $qualifiesFree ? 'Free on this order' : money($fee) . ' · free on orders over ' . money($threshold) }}</span>
                    </div>
                </div>
                <div class="pe-ship__row">
                    <span class="material-symbols-outlined" aria-hidden="true">payments</span>
                    <div>
                        <strong>Cash on delivery</strong>
                        <span>Pay in cash when it reaches your door</span>
                    </div>
                </div>
                <div class="pe-ship__row">
                    <span class="material-symbols-outlined" aria-hidden="true">verified</span>
                    <div>
                        <strong>100% original</strong>
                        <span>{{ site('feature_3_subtitle', '7 day return policy') }}</span>
                    </div>
                </div>
            </div>

            <div class="pe-accordions">
                @if($product->description)
                    <details class="pe-acc" open>
                        <summary>Description <span class="material-symbols-outlined" aria-hidden="true">expand_more</span></summary>
                        <div class="pe-acc__body">
                            <p>{{ $product->description }}</p>
                            @if($product->sku)
                                <p class="pe-acc__meta">Product code: {{ $product->sku }}</p>
                            @endif
                        </div>
                    </details>
                @endif
                <details class="pe-acc">
                    <summary>Delivery &amp; payment <span class="material-symbols-outlined" aria-hidden="true">expand_more</span></summary>
                    <div class="pe-acc__body">
                        <p>We deliver islandwide. Delivery is {{ money($fee) }}, and free on orders over {{ money($threshold) }}.</p>
                        <p>Pay in cash on delivery — nothing is charged online.</p>
                    </div>
                </details>
                <details class="pe-acc">
                    <summary>Returns &amp; exchanges <span class="material-symbols-outlined" aria-hidden="true">expand_more</span></summary>
                    <div class="pe-acc__body">
                        <p>{{ site('feature_3_title', 'Easy returns') }} — {{ strtolower(site('feature_3_subtitle', '7 day return policy')) }}.</p>
                        <p><a href="{{ route('page.show', 'terms') }}">Read the full terms</a></p>
                    </div>
                </details>
            </div>
        </div>
    </div>

    {{-- ============================ REVIEWS ============================ --}}
    <section id="reviews" class="pe-reviews" aria-labelledby="reviews-title">
        <div class="pe-rail__head">
            <h2 class="pe-h2" id="reviews-title">Customer <em>reviews</em></h2>
            @if($reviewCount > 0)
                <span class="pe-reviews__summary">
                    <span class="product-stars" style="--rating: {{ $averageRating }};" aria-hidden="true">★★★★★</span>
                    {{ number_format($averageRating, 1) }} · {{ $reviewCount }} {{ Str::plural('review', $reviewCount) }}
                </span>
            @endif
        </div>

        <div class="pe-reviews__grid">
            <div class="pe-reviews__list">
                @forelse($reviews as $review)
                    <article class="pe-review">
                        <div class="pe-review__head">
                            <span class="product-stars" style="--rating: {{ $review->rating }};" aria-label="{{ $review->rating }} out of 5">★★★★★</span>
                            <strong>{{ $review->user->name ?? 'Customer' }}</strong>
                            <time datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->format('M d, Y') }}</time>
                        </div>
                        @if($review->comment)
                            <p>{{ $review->comment }}</p>
                        @endif
                    </article>
                @empty
                    <p class="pe-reviews__empty">No reviews yet. Be the first to review this product.</p>
                @endforelse

                @if($reviews->hasPages())
                    <div class="pe-listing__pages">{{ $reviews->links() }}</div>
                @endif
            </div>

            <div class="pe-reviews__form">
                @auth
                    <div class="review-form-card">
                        <div class="review-form-head">
                            <span class="review-form-icon material-symbols-outlined" aria-hidden="true">rate_review</span>
                            <div>
                                <h3 class="review-form-title">{{ $userReview ? 'Update your review' : 'Write a review' }}</h3>
                                <p class="review-form-sub">Tell other shoppers what you think of {{ $product->name }}.</p>
                            </div>
                        </div>

                        @if($userReview && !$userReview->is_approved)
                            <div class="alert alert-success" style="margin-bottom: var(--space-md);">
                                <span class="material-symbols-outlined" aria-hidden="true">schedule</span> Your review is awaiting approval.
                            </div>
                        @endif

                        <form method="POST" action="{{ route('product.reviews.store', $product) }}">
                            @csrf
                            {{-- Star rating: radio inputs styled as stars. Reversed in the DOM so a
                                 pure-CSS sibling selector can fill every star to the left of the
                                 hovered/checked one — works with keyboard and without JS. --}}
                            <div class="form-group">
                                <span class="form-label" id="rating-label">Your rating</span>
                                <div class="star-input" role="radiogroup" aria-labelledby="rating-label">
                                    @for($i = 5; $i >= 1; $i--)
                                        <input type="radio" name="rating" id="star{{ $i }}" value="{{ $i }}"
                                               {{ (int) old('rating', optional($userReview)->rating ?? 5) === $i ? 'checked' : '' }} required>
                                        <label for="star{{ $i }}" title="{{ $i }} star{{ $i > 1 ? 's' : '' }}">
                                            <span class="material-symbols-outlined" aria-hidden="true">star</span>
                                            <span class="sr-only">{{ $i }} star{{ $i > 1 ? 's' : '' }}</span>
                                        </label>
                                    @endfor
                                </div>
                                @error('rating')<div class="form-error">{{ $message }}</div>@enderror
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="review-comment">Your review <span class="review-optional">(optional)</span></label>
                                <textarea name="comment" id="review-comment" class="form-control review-textarea" rows="4"
                                          maxlength="1000" placeholder="What did you like? How was the fit and quality?">{{ old('comment', optional($userReview)->comment) }}</textarea>
                                @error('comment')<div class="form-error">{{ $message }}</div>@enderror
                            </div>

                            <div class="review-form-actions">
                                <button type="submit" class="btn btn-primary">
                                    {{ $userReview ? 'Update review' : 'Submit review' }}
                                </button>
                                <span class="review-form-note">
                                    <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
                                    Reviews are checked before publishing
                                </span>
                            </div>
                        </form>
                    </div>
                @else
                    <div class="review-login-card">
                        <span class="review-login-stars" aria-hidden="true">★★★★★</span>
                        <h3 class="review-login-title">Share your thoughts</h3>
                        <p class="review-login-sub">Sign in to rate and review this product.</p>
                        <div class="review-login-actions">
                            <a href="{{ route('login') }}" class="btn btn-primary">Log in to review</a>
                            <a href="{{ route('register') }}" class="review-login-link">Create an account</a>
                        </div>
                    </div>
                @endauth
            </div>
        </div>
    </section>

    {{-- ============================ RAILS ============================ --}}
    <div class="pe-block">
        @include('storefront.partials.product-rail', [
            'id'          => 'related',
            'title'       => 'You may also <em>like</em>',
            'link'        => $product->category ? route('category.show', $product->category->slug) : null,
            'products'    => $relatedProducts,
            'wishlistIds' => $wishlistIds,
        ])
    </div>

    @if($product->brand)
        <div class="pe-block">
            @include('storefront.partials.product-rail', [
                'id'          => 'more-brand',
                'title'       => 'More from <em>' . e($product->brand) . '</em>',
                'link'        => route('categories', ['brand' => $product->brand]),
                'products'    => $brandProducts,
                'wishlistIds' => $wishlistIds,
            ])
        </div>
    @endif
</div>
@endsection
