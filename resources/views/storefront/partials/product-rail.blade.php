{{-- Horizontal product rail.
    Accepts:
      $id           unique id (heading anchor + aria wiring)
      $title        heading HTML — trusted markup only (escape any data with e());
                    an <em> renders as the gold italic accent
      $products     collection of products (load them with ->forCard())
      $link         (optional) "View all" destination
      $linkText     (optional) defaults to "View all"
      $note         (optional) short line shown beside the heading
      $tone         (optional) 'dark' renders the rail on a black panel
      $wishlistIds  (optional) --}}
@if($products->isNotEmpty())
<section class="pe-rail {{ ($tone ?? null) === 'dark' ? 'pe-rail--dark' : '' }}"
         aria-labelledby="{{ $id }}-title"
         @if(($tone ?? null) === 'dark') data-surface="dark" @endif>
    <div class="pe-rail__head">
        <div class="pe-rail__titles">
            <h2 class="pe-h2" id="{{ $id }}-title">{!! $title !!}</h2>
            @if(!empty($note))
                <span class="pe-rail__note">{{ $note }}</span>
            @endif
        </div>
        @if(!empty($link))
            <a href="{{ $link }}" class="pe-viewall">
                {{ $linkText ?? 'View all' }}
                <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
            </a>
        @endif
    </div>

    <div class="pe-rail__viewport" data-rail>
        <ul class="pe-rail__track" data-rail-track>
            @foreach($products as $product)
                <li class="pe-rail__item">
                    @include('storefront.partials.product-card', [
                        'product' => $product,
                        'wishlistIds' => $wishlistIds ?? [],
                    ])
                </li>
            @endforeach
        </ul>
        <button type="button" class="pe-rail__arrow pe-rail__arrow--prev" data-rail-prev aria-label="Scroll {{ strip_tags($title) }} back" hidden>
            <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
        </button>
        <button type="button" class="pe-rail__arrow pe-rail__arrow--next" data-rail-next aria-label="Scroll {{ strip_tags($title) }} forward" hidden>
            <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
        </button>
    </div>
</section>
@endif
