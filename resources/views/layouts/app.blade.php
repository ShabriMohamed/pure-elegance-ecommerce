<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'Pure Elegance - Premium fashion for Men & Women. Timeless style, delivered to your door.')">
    <meta property="og:title" content="@yield('title', 'Pure Elegance') | Timeless Fashion">
    <meta property="og:description" content="@yield('meta_description', 'Pure Elegance - Premium fashion for Men & Women.')">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Pure Elegance">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('og_image', asset('images/hero-banner.jpg'))">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="@yield('og_image', asset('images/hero-banner.jpg'))">
    <title>@yield('title', 'Pure Elegance') | Timeless Fashion</title>
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <meta name="theme-color" content="#111111">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,300,0,0&display=block" rel="stylesheet">
    {{-- Runs after the icon stylesheet is parsed, so the font face exists; reveals icons once the font is in. --}}
    <script>(function(d){var r=d.documentElement,ok=function(){r.classList.add("icons-ready")};if(!d.fonts){ok();return}d.fonts.load("24px \"Material Symbols Outlined\"").then(ok,ok)})(document)</script>
    @vite(['resources/css/app.css', 'resources/css/storefront.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="pe-store">

    <a class="skip-link" href="#main">Skip to main content</a>

    @php
        // Read-only count — never creates a cart row just to render the badge.
        try {
            $cartCount = app(\App\Services\CartService::class)->getCartCount();
        } catch (\Throwable $e) {
            $cartCount = 0;
        }

        $departments = $navTree->filter(fn ($d) => $d->slug !== 'sale' && $d->product_count > 0)->values();
        $departmentArt = ['men' => 'images/category-men.webp', 'women' => 'images/category-women.webp'];
        $contactEmail = site('contact_email', 'info@pureelegance.lk');
        $contactPhone = site('contact_phone', '+94 77 123 4567');
    @endphp

    {{-- ======================================================================
         HEADER — utility bar, then one row: logo · centred nav · search pill · icons.
         Mega panels hang from each nav item (hover / keyboard focus).
         The utility bar collapses on scroll (app.js toggles .is-scrolled).
         ====================================================================== --}}
    <header class="store-header pe-header" id="site-header">
        <div class="pe-utility" data-surface="dark">
            <div class="container pe-utility__inner">
                <nav class="pe-utility__links" aria-label="Help">
                    <a href="{{ route('page.show', 'about') }}">About us</a>
                    <a href="mailto:{{ $contactEmail }}">Help</a>
                    <a href="tel:{{ preg_replace('/\s+/', '', $contactPhone) }}" class="pe-utility__phone">{{ $contactPhone }}</a>
                </nav>

                @if(site_bool('announcement_bar_enabled', true))
                    <p class="pe-utility__note">
                        <span class="material-symbols-outlined" aria-hidden="true">local_shipping</span>
                        <span>{{ site('announcement_bar_text', 'Free delivery on orders over') }}
                            <strong>{{ site('announcement_bar_highlight', money(\App\Support\DeliveryFee::threshold())) }}</strong></span>
                    </p>
                @endif

                <nav class="pe-utility__links pe-utility__links--end" aria-label="Account">
                    @auth
                        <a href="{{ route('account.orders') }}">My orders</a>
                        <a href="{{ route('account.dashboard') }}">Hi, {{ \Illuminate\Support\Str::limit(auth()->user()->first_name ?: auth()->user()->name, 14) }}</a>
                    @else
                        <a href="{{ route('register') }}">Join us</a>
                        <a href="{{ route('login') }}">Sign in</a>
                    @endauth
                </nav>
            </div>
        </div>

        <div class="container pe-header__bar">
            <button class="pe-icon-btn pe-header__menu" aria-label="Open menu" aria-controls="mobile-drawer" aria-expanded="false" id="menu-toggle">
                <span class="material-symbols-outlined" aria-hidden="true">menu</span>
            </button>

            <a href="{{ route('home') }}" class="pe-logo" aria-label="Pure Elegance home">
                <img class="pe-logo__img" src="{{ asset('images/logo.webp') }}" alt="Pure Elegance" width="393" height="320">
            </a>

            {{-- Desktop navigation with mega panels --}}
            <nav class="pe-nav" aria-label="Shop">
                <ul class="pe-nav__list">
                    @if($navHasSale)
                        <li class="pe-nav__item">
                            <a href="{{ route('sale') }}" class="pe-nav__link pe-nav__link--sale {{ request()->routeIs('sale') ? 'is-current' : '' }}">Sale</a>
                        </li>
                    @endif

                    <li class="pe-nav__item" data-mega>
                        <a href="{{ route('new-arrivals') }}" class="pe-nav__link {{ request()->routeIs('new-arrivals') ? 'is-current' : '' }}" aria-haspopup="true">New &amp; Featured</a>
                        <div class="pe-mega">
                            <div class="container pe-mega__inner">
                                <div class="pe-mega__cols">
                                    <div class="pe-mega__col">
                                        <p class="pe-mega__title">Just in</p>
                                        <a href="{{ route('new-arrivals') }}">New arrivals</a>
                                        <a href="{{ route('categories', ['sort' => 'featured']) }}">Featured pieces</a>
                                        <a href="{{ route('categories', ['price' => 'under-50k']) }}">Under LKR 50,000</a>
                                        <a href="{{ route('categories', ['sort' => 'popular']) }}">Most viewed</a>
                                        @if($navHasSale)<a href="{{ route('sale') }}">Sale</a>@endif
                                    </div>
                                    @foreach($departments as $department)
                                        <div class="pe-mega__col">
                                            <p class="pe-mega__title">{{ $department->name }}</p>
                                            @foreach($department->nodes->where('product_count', '>', 0) as $section)
                                                <a href="{{ route('category.show', $section->slug) }}">{{ $section->name }}</a>
                                            @endforeach
                                        </div>
                                    @endforeach
                                    <div class="pe-mega__col">
                                        <p class="pe-mega__title">Top labels</p>
                                        @foreach($navBrands->take(6) as $brand)
                                            <a href="{{ route('categories', ['brand' => $brand->name]) }}">{{ $brand->name }}</a>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </li>

                    @foreach($departments as $department)
                        @php
                            $isCurrent = request()->routeIs('category.show') && (
                                request()->route('slug') === $department->slug
                                || \App\Support\Catalog::flat()->firstWhere('slug', request()->route('slug'))?->gender === $department->gender
                            );
                            $deptBrands = $navBrands->filter(fn ($b) => in_array($department->gender, $b->genders, true))->take(8);
                        @endphp
                        <li class="pe-nav__item" data-mega>
                            <a href="{{ route('category.show', $department->slug) }}" class="pe-nav__link {{ $isCurrent ? 'is-current' : '' }}" aria-haspopup="true">{{ $department->name }}</a>
                            <div class="pe-mega">
                                <div class="container pe-mega__inner">
                                    <div class="pe-mega__cols">
                                        @foreach($department->nodes->where('product_count', '>', 0) as $section)
                                            <div class="pe-mega__col">
                                                <a class="pe-mega__title" href="{{ route('category.show', $section->slug) }}">{{ $section->name }}</a>
                                                @foreach($section->nodes->where('product_count', '>', 0) as $leaf)
                                                    <a href="{{ route('category.show', $leaf->slug) }}">{{ $leaf->name }}</a>
                                                @endforeach
                                                @if($section->nodes->where('product_count', '>', 0)->isNotEmpty())
                                                    <a href="{{ route('category.show', $section->slug) }}" class="pe-mega__all">All {{ strtolower($section->name) }}</a>
                                                @endif
                                            </div>
                                        @endforeach
                                        @if($deptBrands->isNotEmpty())
                                            <div class="pe-mega__col">
                                                <p class="pe-mega__title">Shop by brand</p>
                                                @foreach($deptBrands as $brand)
                                                    <a href="{{ route('category.show', ['slug' => $department->slug, 'brand' => $brand->name]) }}">{{ $brand->name }}</a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                    @if(isset($departmentArt[$department->slug]))
                                        <a href="{{ route('category.show', $department->slug) }}" class="pe-mega__feature">
                                            <img src="{{ asset($departmentArt[$department->slug]) }}" alt="" width="320" height="400" loading="lazy" decoding="async">
                                            <span class="pe-mega__feature-copy">
                                                <strong>The {{ strtolower($department->name) }}’s <em>edit</em></strong>
                                                <span>Shop all {{ $department->product_count }} pieces <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></span>
                                            </span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach

                    <li class="pe-nav__item" data-mega>
                        <a href="{{ route('categories') }}" class="pe-nav__link {{ request()->filled('brand') ? 'is-current' : '' }}" aria-haspopup="true">Brands</a>
                        <div class="pe-mega">
                            <div class="container pe-mega__inner">
                                <div class="pe-mega__brands">
                                    @foreach($navBrands->sortBy('name') as $brand)
                                        <a href="{{ route('categories', ['brand' => $brand->name]) }}" class="pe-mega__brand">
                                            <span class="pe-mega__brand-name">{{ $brand->name }}</span>
                                            <span class="pe-mega__brand-count">{{ $brand->count }} {{ \Illuminate\Support\Str::plural('piece', $brand->count) }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </li>
                </ul>
            </nav>

            <div class="pe-header__actions">
                <button type="button" class="pe-search-pill" id="sf-search-trigger" aria-label="Search products">
                    <span class="material-symbols-outlined" aria-hidden="true">search</span>
                    <span class="pe-search-pill__text">Search</span>
                    <kbd class="pe-search-pill__kbd" aria-hidden="true">Ctrl K</kbd>
                </button>
                <button type="button" class="pe-icon-btn pe-header__search-icon" aria-label="Search" id="sf-search-trigger-icon">
                    <span class="material-symbols-outlined" aria-hidden="true">search</span>
                </button>
                <a href="{{ auth()->check() ? route('wishlist.index') : route('login') }}" class="pe-icon-btn pe-header__wish" aria-label="Wishlist">
                    <span class="material-symbols-outlined" aria-hidden="true">favorite</span>
                </a>
                <a href="{{ route('cart.index') }}" class="pe-icon-btn" aria-label="Shopping bag{{ $cartCount ? ', ' . $cartCount . ' items' : '' }}">
                    <span class="material-symbols-outlined" aria-hidden="true">shopping_bag</span>
                    @if($cartCount > 0)
                        <span class="pe-bag-count">{{ $cartCount }}</span>
                    @endif
                </a>
                <a href="{{ auth()->check() ? route('account.dashboard') : route('login') }}" class="pe-icon-btn pe-header__account" aria-label="{{ auth()->check() ? 'My account' : 'Sign in' }}">
                    <span class="material-symbols-outlined" aria-hidden="true">person</span>
                </a>
            </div>
        </div>
    </header>

    {{-- ======================================================================
         MOBILE DRAWER — departments as accordions, then brands and account.
         ====================================================================== --}}
    <div class="mobile-drawer-overlay" id="drawer-overlay"></div>
    <nav class="mobile-drawer pe-drawer" id="mobile-drawer" aria-label="Menu">
        <div class="pe-drawer__head">
            <a href="{{ route('home') }}" class="pe-logo" aria-label="Pure Elegance home">
                <img class="pe-logo__img" src="{{ asset('images/logo.webp') }}" alt="Pure Elegance" width="393" height="320">
            </a>
            <button class="pe-icon-btn" id="drawer-close" aria-label="Close menu">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>

        <div class="pe-drawer__body">
            <a href="{{ route('new-arrivals') }}" class="pe-drawer__row">New arrivals</a>
            @if($navHasSale)
                <a href="{{ route('sale') }}" class="pe-drawer__row pe-drawer__row--sale">Sale</a>
            @endif

            @foreach($departments as $department)
                <details class="pe-drawer__group">
                    <summary class="pe-drawer__row">
                        {{ $department->name }}
                        <span class="material-symbols-outlined" aria-hidden="true">expand_more</span>
                    </summary>
                    <div class="pe-drawer__links">
                        <a href="{{ route('category.show', $department->slug) }}" class="pe-drawer__all">Shop all {{ strtolower($department->name) }}</a>
                        @foreach($department->nodes->where('product_count', '>', 0) as $section)
                            <a href="{{ route('category.show', $section->slug) }}">{{ $section->name }}</a>
                        @endforeach
                    </div>
                </details>
            @endforeach

            <details class="pe-drawer__group">
                <summary class="pe-drawer__row">
                    Brands
                    <span class="material-symbols-outlined" aria-hidden="true">expand_more</span>
                </summary>
                <div class="pe-drawer__links">
                    @foreach($navBrands->sortBy('name') as $brand)
                        <a href="{{ route('categories', ['brand' => $brand->name]) }}">{{ $brand->name }}</a>
                    @endforeach
                </div>
            </details>

            <a href="{{ route('categories', ['price' => 'under-50k']) }}" class="pe-drawer__row">Under LKR 50,000</a>
        </div>

        <div class="pe-drawer__foot">
            @auth
                <a href="{{ route('account.dashboard') }}"><span class="material-symbols-outlined" aria-hidden="true">person</span> My account</a>
                <a href="{{ route('account.orders') }}"><span class="material-symbols-outlined" aria-hidden="true">inventory_2</span> Orders</a>
                <a href="{{ route('wishlist.index') }}"><span class="material-symbols-outlined" aria-hidden="true">favorite</span> Wishlist</a>
            @else
                <a href="{{ route('login') }}"><span class="material-symbols-outlined" aria-hidden="true">login</span> Sign in</a>
                <a href="{{ route('register') }}"><span class="material-symbols-outlined" aria-hidden="true">person_add</span> Join us</a>
            @endauth
            <a href="mailto:{{ $contactEmail }}"><span class="material-symbols-outlined" aria-hidden="true">support_agent</span> Help</a>
        </div>
    </nav>

    <!-- Main Content -->
    <main id="main">
        @if(session('success'))
            <div class="container pe-flash">
                <div class="alert alert-success" role="status">
                    <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="container pe-flash">
                <div class="alert alert-error" role="alert">
                    <span class="material-symbols-outlined" aria-hidden="true">error</span>
                    {{ session('error') }}
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    {{-- ======================================================================
         FOOTER — brand + contact + newsletter, link columns, brand directory,
         payment line, legal bar.
         ====================================================================== --}}
    <footer class="pe-footer" data-surface="dark">
        <div class="container">
            <div class="pe-footer__top">
                <div class="pe-footer__brand">
                    <a href="{{ route('home') }}" class="pe-logo pe-logo--light" aria-label="Pure Elegance home">
                        <img class="pe-logo__img" src="{{ asset('images/logo-light.webp') }}" alt="Pure Elegance" width="393" height="320" loading="lazy">
                    </a>
                    <p class="pe-footer__blurb">Original branded fashion for men and women, chosen piece by piece and delivered islandwide.</p>
                    <ul class="pe-footer__contact">
                        <li>
                            <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                            <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                        </li>
                        <li>
                            <span class="material-symbols-outlined" aria-hidden="true">call</span>
                            <a href="tel:{{ preg_replace('/\s+/', '', $contactPhone) }}">{{ $contactPhone }}</a>
                        </li>
                    </ul>

                    <div class="pe-footer__newsletter" id="newsletter">
                        <h2 class="pe-footer__heading">{{ site('newsletter_title', 'Stay updated') }}</h2>
                        <p>{{ site('newsletter_subtitle', 'New drops, restocks and member offers, straight to your inbox.') }}</p>

                        @if(session('newsletter_status'))
                            <p class="pe-footer__status pe-footer__status--ok" role="status">
                                <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                                {{ session('newsletter_status') }}
                            </p>
                        @endif
                        @if($errors->newsletter->has('email'))
                            <p class="pe-footer__status pe-footer__status--error" role="alert" id="newsletter-error">
                                <span class="material-symbols-outlined" aria-hidden="true">error</span>
                                {{ $errors->newsletter->first('email') }}
                            </p>
                        @endif

                        <form class="pe-footer__form" method="POST" action="{{ route('newsletter.store') }}" data-newsletter>
                            @csrf
                            <label class="sr-only" for="newsletter-email">Email address</label>
                            <input type="email"
                                   id="newsletter-email"
                                   name="email"
                                   placeholder="Email address"
                                   autocomplete="email"
                                   @if($errors->newsletter->has('email')) aria-invalid="true" aria-describedby="newsletter-error" @endif
                                   required>
                            {{-- Honeypot: hidden from real users; bots that fill it are silently dropped. --}}
                            <input type="text" name="website" tabindex="-1" autocomplete="off" class="sr-only" aria-hidden="true">
                            <button type="submit" aria-label="Subscribe">
                                <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                            </button>
                        </form>
                    </div>
                </div>

                <nav class="pe-footer__col" aria-label="Shop">
                    <h2 class="pe-footer__heading">Shop</h2>
                    @foreach($departments as $department)
                        <a href="{{ route('category.show', $department->slug) }}">{{ $department->name }}</a>
                    @endforeach
                    <a href="{{ route('new-arrivals') }}">New arrivals</a>
                    <a href="{{ route('categories') }}">All products</a>
                    <a href="{{ route('categories', ['price' => 'under-50k']) }}">Under LKR 50,000</a>
                    @if($navHasSale)<a href="{{ route('sale') }}">Sale</a>@endif
                </nav>

                <nav class="pe-footer__col" aria-label="Account">
                    <h2 class="pe-footer__heading">Account</h2>
                    @auth
                        <a href="{{ route('account.dashboard') }}">My account</a>
                        <a href="{{ route('account.orders') }}">Orders</a>
                        <a href="{{ route('wishlist.index') }}">Wishlist</a>
                    @else
                        <a href="{{ route('login') }}">Sign in</a>
                        <a href="{{ route('register') }}">Create account</a>
                    @endauth
                    <a href="{{ route('cart.index') }}">Shopping bag</a>
                </nav>

                <nav class="pe-footer__col" aria-label="Help">
                    <h2 class="pe-footer__heading">Help</h2>
                    <a href="mailto:{{ $contactEmail }}">Contact us</a>
                    <a href="tel:{{ preg_replace('/\s+/', '', $contactPhone) }}">Call {{ $contactPhone }}</a>
                    <a href="{{ route('page.show', 'about') }}">About Pure Elegance</a>
                </nav>

                <nav class="pe-footer__col" aria-label="Legal">
                    <h2 class="pe-footer__heading">Legal</h2>
                    <a href="{{ route('page.show', 'privacy') }}">Privacy policy</a>
                    <a href="{{ route('page.show', 'terms') }}">Terms &amp; conditions</a>
                </nav>
            </div>

            @if($navBrands->isNotEmpty())
                <div class="pe-footer__directory">
                    <h2 class="pe-footer__directory-title">Shop by brand</h2>
                    <div class="pe-footer__directory-grid">
                        @foreach($navBrands->sortBy('name') as $brand)
                            <div class="pe-footer__directory-col">
                                <a href="{{ route('categories', ['brand' => $brand->name]) }}" class="pe-footer__directory-brand">{{ $brand->name }}</a>
                                @foreach($brand->sections->take(4) as $section)
                                    <a href="{{ route('category.show', ['slug' => $section->slug, 'brand' => $brand->name]) }}">{{ $section->name }}</a>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="pe-footer__pay">
                <span class="material-symbols-outlined" aria-hidden="true">payments</span>
                Cash on delivery, islandwide · Delivery {{ money(\App\Support\DeliveryFee::baseFee()) }}, free over {{ money(\App\Support\DeliveryFee::threshold()) }}
            </div>
        </div>

        <div class="pe-footer__bottom">
            <div class="container pe-footer__bottom-inner">
                <p>&copy; {{ date('Y') }} Pure Elegance. All rights reserved.</p>
                <p>
                    <a href="{{ route('page.show', 'privacy') }}">Privacy</a>
                    <a href="{{ route('page.show', 'terms') }}">Terms</a>
                </p>
            </div>
        </div>
    </footer>

    <!-- Bottom Navigation Bar (Mobile Only) -->
    <nav class="mobile-bottom-nav mobile-only" aria-label="Quick links">
        <a href="{{ route('home') }}" class="nav-item {{ request()->routeIs('home') ? 'active' : '' }}">
            <span class="material-symbols-outlined" aria-hidden="true">home</span>
            <span>Home</span>
        </a>
        <a href="{{ route('categories') }}" class="nav-item {{ request()->routeIs('categories') || request()->routeIs('category.*') ? 'active' : '' }}">
            <span class="material-symbols-outlined" aria-hidden="true">grid_view</span>
            <span>Shop</span>
        </a>
        <a href="{{ route('new-arrivals') }}" class="nav-item {{ request()->routeIs('new-arrivals') ? 'active' : '' }}">
            <span class="material-symbols-outlined" aria-hidden="true">new_releases</span>
            <span>New</span>
        </a>
        <a href="{{ auth()->check() ? route('wishlist.index') : route('login') }}" class="nav-item {{ request()->routeIs('wishlist.*') ? 'active' : '' }}">
            <span class="material-symbols-outlined" aria-hidden="true">{{ request()->routeIs('wishlist.*') ? 'favorite' : 'favorite_border' }}</span>
            <span>Wishlist</span>
        </a>
        <a href="{{ auth()->check() ? route('account.dashboard') : route('login') }}" class="nav-item {{ request()->routeIs('account.*') ? 'active' : '' }}">
            <span class="material-symbols-outlined" aria-hidden="true">person</span>
            <span>Account</span>
        </a>
    </nav>

    <!-- Back to top -->
    <button type="button" id="back-to-top" class="back-to-top" aria-label="Back to top">
        <span class="material-symbols-outlined" aria-hidden="true">arrow_upward</span>
    </button>

    <!-- Search Overlay Modal -->
    <div id="sf-search-overlay" class="sf-search-overlay" aria-hidden="true">
        <div class="sf-search-modal" role="dialog" aria-modal="true" aria-label="Search products">
            <div class="sf-search-header">
                <span class="material-symbols-outlined" style="color: var(--gold-text); font-size: 1.3rem;" aria-hidden="true">search</span>
                <input type="text" id="sf-search-input" class="sf-search-input" placeholder="Search products, brands, categories..." autocomplete="off" spellcheck="false">
                <button class="sf-close-btn" onclick="sfCloseSearch()" aria-label="Close search">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
            </div>
            <div id="sf-search-results" class="sf-search-results">
                <div class="sf-search-empty" id="sf-search-empty">
                    <span class="material-symbols-outlined" style="font-size: 3.5rem; opacity: 0.12; display: block;" aria-hidden="true">manage_search</span>
                    <div style="margin-top: 0.75rem; font-size: 0.95rem; color: var(--color-muted-text);">Search our entire collection</div>
                    <div style="margin-top: 0.4rem; font-size: 0.78rem; color: rgba(0,0,0,0.2);">Products · Brands · Categories</div>
                </div>
                <div id="sf-search-loading" class="sf-search-loading" style="display: none;">
                    <div class="sf-spinner"></div>
                    <span>Searching...</span>
                </div>
                <div id="sf-search-list"></div>
                <div id="sf-search-no-results" style="display: none; text-align: center; padding: 2.5rem 1rem;">
                    <span class="material-symbols-outlined" style="font-size: 2.5rem; opacity: 0.12; display: block;" aria-hidden="true">search_off</span>
                    <div style="margin-top: 0.5rem; font-size: 0.9rem; color: var(--color-muted-text);">No products found</div>
                    <div style="margin-top: 0.25rem; font-size: 0.78rem; color: rgba(0,0,0,0.2);">Try a different search term</div>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function() {
        const overlay    = document.getElementById('sf-search-overlay');
        const input      = document.getElementById('sf-search-input');
        const resultsList = document.getElementById('sf-search-list');
        const emptyState = document.getElementById('sf-search-empty');
        const loadingEl  = document.getElementById('sf-search-loading');
        const noResults  = document.getElementById('sf-search-no-results');
        const SUGGEST_URL = '{{ route("search.suggestions") }}';
        let timer = null, focusIdx = -1;

        // Open / Close
        window.sfOpenSearch = function() {
            overlay.classList.add('open');
            document.body.style.overflow = 'hidden';
            setTimeout(() => input.focus(), 80);
        };
        window.sfCloseSearch = function() {
            overlay.classList.remove('open');
            document.body.style.overflow = '';
            input.value = '';
            resultsList.innerHTML = '';
            emptyState.style.display = 'block';
            noResults.style.display = 'none';
            loadingEl.style.display = 'none';
            focusIdx = -1;
        };

        // Triggers
        document.getElementById('sf-search-trigger').addEventListener('click', function(e) { e.preventDefault(); sfOpenSearch(); });
        document.getElementById('sf-search-trigger-icon').addEventListener('click', function(e) { e.preventDefault(); sfOpenSearch(); });
        overlay.addEventListener('click', function(e) { if (e.target === overlay) sfCloseSearch(); });

        // Ctrl+K / Cmd+K
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') { e.preventDefault(); sfOpenSearch(); }
            if (e.key === 'Escape' && overlay.classList.contains('open')) sfCloseSearch();
        });

        // Debounced search
        input.addEventListener('input', function() {
            const q = this.value.trim();
            clearTimeout(timer);
            focusIdx = -1;

            if (q.length < 2) {
                resultsList.innerHTML = '';
                noResults.style.display = 'none';
                loadingEl.style.display = 'none';
                emptyState.style.display = 'block';
                return;
            }

            emptyState.style.display = 'none';
            loadingEl.style.display = 'flex';
            noResults.style.display = 'none';

            timer = setTimeout(() => {
                fetch(SUGGEST_URL + '?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(r => r.json())
                .then(data => { loadingEl.style.display = 'none'; render(data); })
                .catch(() => { loadingEl.style.display = 'none'; noResults.style.display = 'block'; });
            }, 220);
        });

        function render(data) {
            resultsList.innerHTML = '';
            let hasResults = false;

            // Categories
            if (data.categories && data.categories.length) {
                hasResults = true;
                const sec = document.createElement('div'); sec.className = 'sf-result-group';
                sec.innerHTML = `<div class="sf-group-header"><span class="material-symbols-outlined" style="font-size: 0.95rem;" aria-hidden="true">category</span>Categories</div>`;
                data.categories.forEach(c => {
                    const a = document.createElement('a'); a.className = 'sf-result-item sf-result-cat';
                    a.href = c.url;
                    a.innerHTML = `<div class="sf-result-avatar"><span class="material-symbols-outlined" style="font-size: 1rem;" aria-hidden="true">folder</span></div><div class="sf-result-info"><div class="sf-result-title">${hl(c.name, data.query)}</div></div><span class="material-symbols-outlined sf-result-arrow" aria-hidden="true">arrow_forward</span>`;
                    sec.appendChild(a);
                });
                resultsList.appendChild(sec);
            }

            // Products
            if (data.products && data.products.length) {
                hasResults = true;
                const sec = document.createElement('div'); sec.className = 'sf-result-group';
                sec.innerHTML = `<div class="sf-group-header"><span class="material-symbols-outlined" style="font-size: 0.95rem;" aria-hidden="true">inventory_2</span>Products</div>`;
                data.products.forEach(p => {
                    const a = document.createElement('a'); a.className = 'sf-result-item';
                    a.href = p.url;
                    let priceHtml = `<span class="sf-result-price">LKR ${p.price}</span>`;
                    if (p.sale_price) {
                        priceHtml = `<span class="sf-result-price sf-result-price--sale">LKR ${p.sale_price}</span><span class="sf-result-price sf-result-price--orig">LKR ${p.price}</span>`;
                    }
                    a.innerHTML = `
                        <div class="sf-result-thumb"><img src="${escHtml(p.image)}" alt="" loading="lazy"></div>
                        <div class="sf-result-info">
                            <div class="sf-result-title">${hl(p.name, data.query)}</div>
                            <div class="sf-result-sub">${escHtml(p.category)}${p.brand ? ' · ' + hl(p.brand, data.query) : ''}</div>
                            <div class="sf-result-prices">${priceHtml}</div>
                        </div>
                        <span class="material-symbols-outlined sf-result-arrow" aria-hidden="true">arrow_forward</span>
                    `;
                    sec.appendChild(a);
                });
                resultsList.appendChild(sec);

                // View all
                const va = document.createElement('a'); va.className = 'sf-view-all';
                va.href = '{{ route("search") }}?q=' + encodeURIComponent(input.value.trim());
                va.innerHTML = `View all results <span class="material-symbols-outlined" style="font-size: 1rem;" aria-hidden="true">arrow_forward</span>`;
                resultsList.appendChild(va);
            }

            noResults.style.display = hasResults ? 'none' : 'block';
        }

        // Shared helpers (defined once in resources/js/app.js). Late-bound so they
        // resolve after the deferred bundle has loaded.
        const escHtml = (s) => window.peEscHtml(s);
        const hl = (text, q) => window.peHighlight(text, q);

        // Keyboard nav
        input.addEventListener('keydown', function(e) {
            const items = resultsList.querySelectorAll('.sf-result-item');
            if (!items.length) return;
            if (e.key === 'ArrowDown') { e.preventDefault(); focusIdx = Math.min(focusIdx + 1, items.length - 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); focusIdx = Math.max(focusIdx - 1, 0); }
            else if (e.key === 'Enter' && focusIdx >= 0) { e.preventDefault(); items[focusIdx].click(); return; }
            else if (e.key === 'Enter') { e.preventDefault(); window.location.href = '{{ route("search") }}?q=' + encodeURIComponent(input.value.trim()); return; }
            else return;
            items.forEach((el, i) => el.classList.toggle('focused', i === focusIdx));
            items[focusIdx]?.scrollIntoView({ block: 'nearest' });
        });
    })();
    </script>
</body>
</html>
