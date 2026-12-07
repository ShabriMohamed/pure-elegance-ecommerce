{{-- Brand panel beside the sign-in / create-account forms (desktop only).
     $title is trusted markup so the gold italic accent can be passed in. --}}
<aside class="pe-auth__aside" data-surface="dark" aria-hidden="true">
    <img src="{{ asset('images/hero-banner.webp') }}" alt="" width="1600" height="1000" decoding="async">
    <div class="pe-auth__aside-copy">
        <p class="pe-auth__aside-title">{!! $title !!}</p>
        <ul class="pe-auth__perks">
            <li><span class="material-symbols-outlined">favorite</span>Save pieces to your wishlist</li>
            <li><span class="material-symbols-outlined">local_shipping</span>Track every order in one place</li>
            <li><span class="material-symbols-outlined">rate_review</span>Review the pieces you’ve bought</li>
        </ul>
    </div>
</aside>
