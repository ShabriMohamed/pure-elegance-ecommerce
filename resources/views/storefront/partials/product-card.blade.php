{{-- Product card.
    Accepts:
      $product      Product model (ideally loaded with ->forCard(): primary image,
                    rating aggregates and `sizes_count`)
      $wishlistIds  (optional) product ids in the shopper's wishlist, to avoid N+1
      $eager        (optional) load the image eagerly (first row above the fold)

    Layout follows the rail/grid pattern: a soft image tile with the discount or
    NEW flag, then brand, name, price (sale in red with the list price struck)
    and an availability chip. The whole card is one link (stretched from the
    name); the wishlist heart is a separate control layered above it. --}}
@php
    $inWishlist = isset($wishlistIds)
        ? in_array($product->id, (array) $wishlistIds)
        : (Auth::check() && \App\Models\Wishlist::where('user_id', Auth::id())->where('product_id', $product->id)->exists());

    $sizes = $product->sizes_count ?? null;
    $stock = (int) $product->stock_quantity;
    $chip = match (true) {
        $stock <= 0 => ['Sold out', 'muted'],
        $sizes === 1 => ['Last size', 'alert'],
        $sizes !== null && $sizes > 1 => [$sizes . ' sizes', ''],
        $stock <= 3 => ['Only ' . $stock . ' left', 'alert'],
        default => null,
    };

    $reviewCount = $product->reviews_count ?? null;
    $reviewAvg = (float) ($product->reviews_avg ?? 0);
@endphp
<article class="pe-card {{ $stock <= 0 ? 'is-sold-out' : '' }}" id="product-card-{{ $product->id }}">
    <div class="pe-card__media">
        <img src="{{ $product->primary_image_url }}"
             alt=""
             width="600" height="600"
             loading="{{ ($eager ?? false) ? 'eager' : 'lazy' }}"
             decoding="async">

        @if($product->discount_percent)
            <span class="pe-card__flag pe-card__flag--sale">−{{ $product->discount_percent }}%</span>
        @elseif($product->is_new_arrival)
            <span class="pe-card__flag">New</span>
        @endif

        <button type="button"
                class="pe-card__wish {{ $inWishlist ? 'is-active' : '' }}"
                onclick="event.preventDefault(); event.stopPropagation(); @auth toggleWishlist({{ $product->id }}) @else window.location.href='{{ route('login') }}' @endauth"
                aria-pressed="{{ $inWishlist ? 'true' : 'false' }}"
                aria-label="Save {{ $product->name }} to wishlist">
            <span class="material-symbols-outlined" aria-hidden="true">{{ $inWishlist ? 'favorite' : 'favorite_border' }}</span>
        </button>
    </div>

    <div class="pe-card__body">
        @if($product->brand)
            <p class="pe-card__brand">{{ $product->brand }}</p>
        @endif
        <h3 class="pe-card__name">
            <a href="{{ route('product.show', $product->slug) }}" class="pe-card__link">{{ $product->name }}</a>
        </h3>

        <p class="pe-card__price">
            @if($product->is_on_sale)
                <span class="pe-card__now pe-card__now--sale">{{ money($product->sale_price) }}</span>
                <s class="pe-card__was">{{ money($product->price) }}</s>
            @else
                <span class="pe-card__now">{{ money($product->price) }}</span>
            @endif
        </p>

        @if($chip || $reviewCount)
            <div class="pe-card__meta">
                @if($chip)
                    <span class="pe-card__chip {{ $chip[1] ? 'pe-card__chip--' . $chip[1] : '' }}">{{ $chip[0] }}</span>
                @endif
                @if($reviewCount)
                    <span class="pe-card__rating" aria-label="Rated {{ number_format($reviewAvg, 1) }} out of 5 from {{ $reviewCount }} reviews">
                        <span class="material-symbols-outlined" aria-hidden="true">star</span>{{ number_format($reviewAvg, 1) }}
                        <span class="pe-card__rating-count">({{ $reviewCount }})</span>
                    </span>
                @endif
            </div>
        @endif
    </div>
</article>
