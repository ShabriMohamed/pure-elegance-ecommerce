@extends('layouts.app')

@php
    $title = $pageTitle;
    $total = $products->total();

    $metaDescription = ($category?->meta_description)
        ?: ($category?->description
            ? \Illuminate\Support\Str::limit(strip_tags($category->description), 155)
            : 'Shop ' . $title . ' at Pure Elegance — original branded fashion, delivered islandwide.');

    // Every filter is a plain link; picking the active option again clears it.
    // Changing any filter drops the page number.
    $link = fn (array $changes) => request()->fullUrlWithQuery(array_merge($changes, ['page' => null]));
    $toggle = fn (string $key, string $value) => $link([$key => ($filters[$key] ?? null) === $value ? null : $value]);

    $clearAll = $link(['cat' => null, 'brand' => null, 'gender' => null, 'price' => null]);
@endphp

@section('title', $category?->meta_title ?: $title)
@section('meta_description', $metaDescription)

@section('content')
<div class="container pe-listing" data-listing>

    <nav class="pe-crumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a>
        @foreach($trail as $crumb)
            <span aria-hidden="true">/</span>
            <a href="{{ route('category.show', $crumb->slug) }}">{{ $crumb->name }}</a>
        @endforeach
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ $title }}</span>
    </nav>

    <div class="pe-listing__head">
        <h1 class="pe-listing__title">
            {{ $title }} <span class="pe-listing__count">({{ number_format($total) }})</span>
        </h1>

        <div class="pe-listing__tools">
            <button type="button" class="pe-tool pe-tool--filters" data-filters-toggle aria-controls="listing-filters" aria-expanded="true">
                <span class="material-symbols-outlined" aria-hidden="true">tune</span>
                <span class="pe-tool__label" data-filters-label>Hide filters</span>
                @if($activeFilters->isNotEmpty())
                    <span class="pe-tool__badge">{{ $activeFilters->count() }}</span>
                @endif
            </button>

            <form method="GET" class="pe-sort" data-sort-form>
                @foreach(request()->except(['sort', 'page']) as $key => $value)
                    @if(is_string($value))
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label for="sort-select" class="pe-sort__label">Sort by</label>
                <select id="sort-select" name="sort" class="pe-sort__select" data-sort-select>
                    @foreach($sorts as $key => $label)
                        <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="pe-tool">Apply</button></noscript>
            </form>
        </div>
    </div>

    @if($activeFilters->isNotEmpty())
        <ul class="pe-chips" aria-label="Active filters">
            @foreach($activeFilters as $key => $label)
                <li>
                    <a href="{{ $link([$key => null]) }}" class="pe-chip" aria-label="Remove filter: {{ $label }}">
                        {{ $label }} <span class="material-symbols-outlined" aria-hidden="true">close</span>
                    </a>
                </li>
            @endforeach
            <li><a href="{{ $clearAll }}" class="pe-chips__clear">Clear all</a></li>
        </ul>
    @endif

    <div class="pe-listing__body">
        {{-- ============================ FILTERS ============================ --}}
        <aside class="pe-filters" id="listing-filters" aria-label="Filters" data-filters>
            <div class="pe-filters__sheet-head">
                <p class="pe-filters__sheet-title">Filters</p>
                <button type="button" class="pe-icon-btn" data-filters-close aria-label="Close filters">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
            </div>

            @if($categoryFacet->count() > 1 || $filters['cat'])
                <details class="pe-facet" open>
                    <summary>Category <span class="material-symbols-outlined" aria-hidden="true">expand_more</span></summary>
                    <ul>
                        <li>
                            <a href="{{ $link(['cat' => null]) }}" class="{{ !$filters['cat'] ? 'is-on' : '' }}">
                                <span>All</span><span class="pe-facet__n">{{ $categoryFacet->sum('count') }}</span>
                            </a>
                        </li>
                        @foreach($categoryFacet as $option)
                            <li>
                                <a href="{{ $toggle('cat', $option->slug) }}" class="{{ $filters['cat'] === $option->slug ? 'is-on' : '' }}"
                                   @if($filters['cat'] === $option->slug) aria-current="true" @endif>
                                    <span>{{ $option->name }}</span><span class="pe-facet__n">{{ $option->count }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif

            @if($genderFacet->count() > 1 || $filters['gender'])
                <details class="pe-facet" open>
                    <summary>Gender <span class="material-symbols-outlined" aria-hidden="true">expand_more</span></summary>
                    <ul>
                        @foreach($genderFacet as $option)
                            <li>
                                <a href="{{ $toggle('gender', $option->key) }}" class="{{ $filters['gender'] === $option->key ? 'is-on' : '' }}"
                                   @if($filters['gender'] === $option->key) aria-current="true" @endif>
                                    <span>{{ $option->label }}</span><span class="pe-facet__n">{{ $option->count }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif

            @if($brandFacet->count() > 1 || $filters['brand'])
                <details class="pe-facet" open>
                    <summary>Brand <span class="material-symbols-outlined" aria-hidden="true">expand_more</span></summary>
                    <ul>
                        @foreach($brandFacet as $name => $count)
                            <li>
                                <a href="{{ $toggle('brand', $name) }}" class="{{ $filters['brand'] === $name ? 'is-on' : '' }}"
                                   @if($filters['brand'] === $name) aria-current="true" @endif>
                                    <span>{{ $name }}</span><span class="pe-facet__n">{{ $count }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif

            @if($priceFacet->count() > 1 || $filters['price'])
                <details class="pe-facet" open>
                    <summary>Price <span class="material-symbols-outlined" aria-hidden="true">expand_more</span></summary>
                    <ul>
                        @foreach($priceFacet as $option)
                            <li>
                                <a href="{{ $toggle('price', $option->key) }}" class="{{ $filters['price'] === $option->key ? 'is-on' : '' }}"
                                   @if($filters['price'] === $option->key) aria-current="true" @endif>
                                    <span>{{ $option->label }}</span><span class="pe-facet__n">{{ $option->count }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif

            <div class="pe-filters__sheet-foot">
                <a href="{{ $clearAll }}" class="pe-btn pe-btn--ghost">Clear</a>
                <button type="button" class="pe-btn pe-btn--ink" data-filters-close>Show {{ number_format($total) }} {{ \Illuminate\Support\Str::plural('result', $total) }}</button>
            </div>
        </aside>
        <div class="pe-filters__scrim" data-filters-close hidden></div>

        {{-- ============================ RESULTS ============================ --}}
        <div class="pe-listing__results">
            @if($products->count() > 0)
                <ul class="pe-grid">
                    @foreach($products as $i => $product)
                        <li>
                            @include('storefront.partials.product-card', [
                                'product' => $product,
                                'wishlistIds' => $wishlistIds ?? [],
                                'eager' => $i < 4,
                            ])
                        </li>
                    @endforeach
                </ul>

                @if($products->hasPages())
                    <div class="pe-listing__pages">
                        {{ $products->links() }}
                    </div>
                @endif
            @else
                <div class="pe-empty">
                    <span class="material-symbols-outlined" aria-hidden="true">search_off</span>
                    <h2>Nothing matches those filters</h2>
                    <p>Try removing a filter, or browse everything we have in stock.</p>
                    <div class="pe-empty__actions">
                        @if($activeFilters->isNotEmpty())
                            <a href="{{ $clearAll }}" class="pe-btn pe-btn--ink">Clear filters</a>
                        @endif
                        <a href="{{ route('categories') }}" class="pe-btn pe-btn--ghost">All products</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
