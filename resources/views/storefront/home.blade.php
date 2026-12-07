@extends('layouts.app')

@section('title', 'Home')
@section('meta_description', 'Pure Elegance — original branded fashion for Men & Women. Curated collections, islandwide delivery and secure checkout.')

@push('styles')
    {{-- The hero headline is the first thing painted; fetch its face early. --}}
    <link rel="preload" href="{{ Vite::asset('resources/fonts/google-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite('resources/css/home.css')
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                'name'  => 'Pure Elegance',
                'url'   => url('/'),
                'logo'  => asset('favicon.svg'),
                'email' => site('contact_email', 'info@pureelegance.lk'),
                'telephone' => site('contact_phone', '+94 77 123 4567'),
            ],
            [
                '@type' => 'WebSite',
                'name'  => 'Pure Elegance',
                'url'   => url('/'),
                'potentialAction' => [
                    '@type'       => 'SearchAction',
                    'target'      => route('search') . '?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
    </script>
@endpush

@section('content')
@php
    /* ------------------------------------------------------------------
       Hero slides — built from the admin-managed banners, with a curated
       fallback set so the hero is never a single static frame on a fresh
       install. Each banner may carry its own description; the generic line
       is only used when it has none.
    ------------------------------------------------------------------ */
    $heroSlides = $banners->map(fn ($banner) => [
        'title'       => $banner->title ?: 'Timeless style. Made distinctly yours.',
        'description' => $banner->subtitle ?: 'Original branded pieces for men and women.',
        'image'       => $banner->image_url,
        'cta_text'    => $banner->cta_text ?: 'Shop the collection',
        'cta_link'    => $banner->cta_link ?: route('categories'),
    ])->values();

    if ($heroSlides->count() < 2) {
        $heroSlides = collect([
            [
                'title'       => 'Timeless fashion. Pure elegance.',
                'description' => 'Premium fashion for Men & Women. Elevate your everyday style.',
                'image'       => asset('images/hero-1.webp'),
                'focus'       => '57% 30%',
                'cta_text'    => 'Shop now',
                'cta_link'    => route('categories'),
            ],
            [
                'title'       => 'Wear your confidence.',
                'description' => 'Modern silhouettes and considered essentials for every occasion.',
                'image'       => asset('images/hero-2.webp'),
                'cta_text'    => 'Explore men',
                'cta_link'    => route('categories', ['gender' => 'men']),
            ],
            [
                'title'       => 'Elevate your everyday.',
                'description' => 'Refined pieces designed to move with your life and your style.',
                'image'       => asset('images/hero-3.webp'),
                'focus'       => '50% 0%',
                'cta_text'    => 'Explore women',
                'cta_link'    => route('categories', ['gender' => 'women']),
            ],
        ]);
    }

    $slideCount = $heroSlides->count();

    $assurances = [
        ['icon' => 'local_shipping',    'title' => site('feature_1_title', 'Cash on delivery'), 'desc' => site('feature_1_subtitle', 'Islandwide delivery')],
        ['icon' => 'workspace_premium', 'title' => site('feature_2_title', '100% original'),    'desc' => site('feature_2_subtitle', 'Branded products')],
        ['icon' => 'sync_alt',          'title' => site('feature_3_title', 'Easy returns'),     'desc' => site('feature_3_subtitle', '7 day return policy')],
        ['icon' => 'lock',              'title' => site('feature_4_title', 'Secure payment'),   'desc' => site('feature_4_subtitle', 'Safe & secure checkout')],
    ];


    $waNumber = preg_replace('/\D+/', '', (string) site('whatsapp_number', ''));
    $helpHref = $waNumber
        ? 'https://wa.me/' . $waNumber
        : 'mailto:' . site('contact_email', 'info@pureelegance.lk');

    $contactPhone = site('contact_phone', '+94 77 123 4567');
@endphp

<div class="pe-home">

{{-- ==========================================================================
     HERO — full-bleed editorial carousel
     The image runs edge to edge with no gutter, radius or shadow. The copy
     inside rides `.container`, so the headline still lines up with every
     section below it while the artwork fills the screen.
     ========================================================================== --}}
<section class="pe-hero"
         id="hero"
         data-hero
         aria-roledescription="carousel"
         aria-label="Pure Elegance highlights">
        <div class="pe-hero__viewport">
            @foreach($heroSlides as $index => $slide)
                <article class="pe-hero__slide {{ $index === 0 ? 'is-active' : '' }}"
                         data-hero-slide
                         aria-hidden="{{ $index === 0 ? 'false' : 'true' }}"
                         aria-roledescription="slide"
                         aria-label="{{ $index + 1 }} of {{ $slideCount }}">

                    <div class="pe-hero__visual">
                        <img src="{{ $slide['image'] }}"
                             alt=""
                             style="--focus: {{ $slide['focus'] ?? '50% 30%' }}"
                             width="1600" height="1000"
                             fetchpriority="{{ $index === 0 ? 'high' : 'low' }}"
                             loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                             decoding="async">
                    </div>
                    {{-- `.container` here is what keeps the headline on the same
                         grid as the sections below, now that the artwork itself
                         is full-bleed. --}}
                    <div class="pe-hero__inner container">
                        <div class="pe-hero__copy">
                            {{-- Only the first slide is an <h1>; the rest are <h2> so the
                                 page keeps exactly one top-level heading. --}}
                            @if($index === 0)
                                <h1 class="pe-hero__title pe-hero__rise" style="--d:0">{{ $slide['title'] }}</h1>
                            @else
                                <h2 class="pe-hero__title pe-hero__rise" style="--d:0">{{ $slide['title'] }}</h2>
                            @endif

                            <p class="pe-hero__description pe-hero__rise" style="--d:1">{{ $slide['description'] }}</p>

                            <div class="pe-hero__actions pe-hero__rise" style="--d:2">
                                <a href="{{ $slide['cta_link'] }}" class="pe-hero__cta">
                                    <span>{{ $slide['cta_text'] }}</span>
                                    <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                                </a>
                                <a href="{{ route('new-arrivals') }}" class="pe-hero__link">
                                    Explore new arrivals
                                    <span class="material-symbols-outlined" aria-hidden="true">north_east</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach

            @if($slideCount > 1)
                <div class="pe-hero__controls container">
                    <button type="button" class="pe-hero__arrow" data-hero-prev aria-label="Previous highlight">
                        <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
                    </button>
                    <div class="pe-hero__dots" role="tablist" aria-label="Choose a highlight">
                        @foreach($heroSlides as $index => $slide)
                            <button type="button"
                                    class="pe-hero__dot {{ $index === 0 ? 'is-active' : '' }}"
                                    data-hero-dot="{{ $index }}"
                                    role="tab"
                                    aria-selected="{{ $index === 0 ? 'true' : 'false' }}"
                                    aria-label="Show highlight {{ $index + 1 }}"></button>
                        @endforeach
                    </div>
                    <button type="button" class="pe-hero__arrow" data-hero-next aria-label="Next highlight">
                        <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                    </button>
                    <span class="pe-hero__progress" aria-hidden="true"><i data-hero-progress></i></span>
                </div>

                {{-- Slide changes are announced here rather than on the slides
                     themselves, so a screen reader gets one calm update. --}}
                <p class="sr-only" aria-live="polite" data-hero-live>Highlight 1 of {{ $slideCount }}</p>
            @endif
        </div>
</section>


{{-- ==========================================================================
     PROMISES — one slim line of what every order gets.
     ========================================================================== --}}
<section class="container pe-promises" aria-label="Why shop with Pure Elegance">
    <ul class="pe-promises__list">
        @foreach($assurances as $item)
            <li>
                <span class="material-symbols-outlined" aria-hidden="true">{{ $item['icon'] }}</span>
                <span class="pe-promises__text"><strong>{{ $item['title'] }}</strong> <span>{{ $item['desc'] }}</span></span>
            </li>
        @endforeach
    </ul>
</section>

{{-- ==========================================================================
     SPOTLIGHT — black panel rail: the sale while there is one, else the edit.
     ========================================================================== --}}
<div class="container pe-block">
    @include('storefront.partials.product-rail', [
        'id'          => 'spotlight',
        'tone'        => 'dark',
        'title'       => $spotlightIsSale ? 'The <em>sale</em> edit' : 'Featured <em>pieces</em>',
        'note'        => $spotlightIsSale ? 'Up to ' . $spotlightProducts->max('discount_percent') . '% off' : null,
        'link'        => $spotlightIsSale ? route('sale') : route('categories', ['sort' => 'featured']),
        'products'    => $spotlightProducts,
        'wishlistIds' => $wishlistIds,
    ])
</div>

{{-- ==========================================================================
     SHOP BY CATEGORY — tinted tiles, each fronted by a real product from it.
     ========================================================================== --}}
@if($categoryTiles->isNotEmpty())
<section class="container pe-block" aria-labelledby="tiles-title">
    <div class="pe-rail__head">
        <h2 class="pe-h2" id="tiles-title">Shop by <em>category</em></h2>
        <a href="{{ route('categories') }}" class="pe-viewall">
            All products <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
        </a>
    </div>
    <ul class="pe-tiles">
        @foreach($categoryTiles as $i => $tile)
            <li>
                <a href="{{ route('category.show', $tile->slug) }}" class="pe-tile">
                    <span class="pe-tile__media">
                        {{-- A category with no product photo yet falls back to its department photograph. --}}
                        <img src="{{ $tile->image ?: asset('images/category-' . \Illuminate\Support\Str::slug($tile->department) . '.webp') }}"
                             alt="" width="400" height="400" loading="lazy" decoding="async">
                    </span>
                    <span class="pe-tile__label">
                        <span class="pe-tile__name">{{ $tile->name }}</span>
                        <span class="pe-tile__go" aria-hidden="true">
                            <span class="material-symbols-outlined">arrow_forward</span>
                        </span>
                        <span class="pe-tile__dept">@if($tile->department){{ $tile->department }} · @endif{{ $tile->count }} {{ \Illuminate\Support\Str::plural('piece', $tile->count) }}</span>
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
</section>
@endif

{{-- ==========================================================================
     UNDER 50K
     ========================================================================== --}}
<div class="container pe-block">
    @include('storefront.partials.product-rail', [
        'id'          => 'budget',
        'title'       => 'Most wanted under <em>50K</em>',
        'link'        => route('categories', ['price' => 'under-50k']),
        'linkText'    => 'View more',
        'products'    => $budgetProducts,
        'wishlistIds' => $wishlistIds,
    ])
</div>

{{-- ==========================================================================
     SHOP BY BRAND — logo tiles (scrolling row on phones, centred grid on desktop).
     ========================================================================== --}}
@if($brands->isNotEmpty())
<section class="container pe-block" aria-labelledby="brands-title">
    <div class="pe-rail__head">
        <h2 class="pe-h2" id="brands-title">Shop by <em>brand</em></h2>
    </div>
    <ul class="pe-brand-row">
        @foreach($brands->sortBy('name') as $brand)
            @php $logo = $brandLogos[$brand->name] ?? null; @endphp
            <li>
                <a href="{{ route('categories', ['brand' => $brand->name]) }}" class="pe-brand-tile">
                    {{-- The brand's own logo when there is one; otherwise the name is typeset as the wordmark. --}}
                    <span class="pe-brand-tile__mark">
                        @if($logo)
                            <img src="{{ $logo }}" alt="{{ $brand->name }}" loading="lazy" decoding="async">
                        @else
                            <span class="pe-brand-tile__word">{{ $brand->name }}</span>
                        @endif
                    </span>
                    <span class="pe-brand-tile__count">{{ $brand->count }} {{ \Illuminate\Support\Str::plural('piece', $brand->count) }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</section>
@endif

{{-- ==========================================================================
     HELP — one direct line to the team before ordering.
     ========================================================================== --}}
<section class="container pe-block" aria-labelledby="help-title">
    <div class="pe-help" data-surface="dark">
        <div class="pe-help__copy">
            <h2 class="pe-h2" id="help-title">Need help <em>choosing?</em></h2>
            <p>Ask us about sizing, stock or a gift before you order.</p>
        </div>
        <div class="pe-help__actions">
            <a href="{{ $helpHref }}" class="pe-btn pe-btn--gold" @if($waNumber) target="_blank" rel="noopener" @endif>
                <span class="material-symbols-outlined" aria-hidden="true">{{ $waNumber ? 'chat' : 'mail' }}</span>
                {{ $waNumber ? 'Message us on WhatsApp' : 'Email the team' }}
            </a>
            <a href="tel:{{ preg_replace('/\s+/', '', $contactPhone) }}" class="pe-help__phone">or call {{ $contactPhone }}</a>
        </div>
    </div>
</section>

{{-- ==========================================================================
     NEW ARRIVALS + BRAND RAILS
     ========================================================================== --}}
<div class="container pe-block">
    @include('storefront.partials.product-rail', [
        'id'          => 'new',
        'title'       => 'Just <em>landed</em>',
        'link'        => route('new-arrivals'),
        'linkText'    => 'View more',
        'products'    => $newArrivals,
        'wishlistIds' => $wishlistIds,
    ])
</div>

@foreach($brandRails as $i => $rail)
    <div class="container pe-block">
        @include('storefront.partials.product-rail', [
            'id'          => 'brand-' . $i,
            'title'       => e($rail->name),
            'link'        => route('categories', ['brand' => $rail->name]),
            'linkText'    => 'View more',
            'products'    => $rail->products,
            'wishlistIds' => $wishlistIds,
        ])
    </div>
@endforeach

{{-- ==========================================================================
     STORY
     ========================================================================== --}}
{{-- The photograph is the section's background: its empty left side carries the copy. --}}
<section class="pe-story" aria-labelledby="story-title"
         style="--story-bg: url('{{ asset('images/story.webp') }}')">
    <div class="container">
        <div class="pe-story__copy">
            <h2 class="pe-h2 pe-h2--xl" id="story-title">Discover original<br><em>branded</em> fashion</h2>
            <p>
                At Pure Elegance we believe fashion is more than clothing — it is a statement of who you are.
                We curate original branded pieces from the finest designers, pairing timeless elegance with
                contemporary style. Every item is handpicked for authenticity, quality and the perfect fit.
            </p>
            <a href="{{ route('page.show', 'about') }}" class="pe-btn pe-btn--ink">
                Our story <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
            </a>
        </div>
    </div>
</section>

</div>{{-- /.pe-home --}}

@vite('resources/js/home.js')
@endsection
