// Make self-hosted fonts part of the Vite manifest so Blade can preload them with Vite::asset().
import.meta.glob(['../fonts/**']);

import './bootstrap';

// ========================================
// Shared search helpers
// The command-palette search markup lives in each layout, but the XSS-escaping
// and highlight logic is defined ONCE here (was duplicated in both layouts).
// ========================================
window.peEscHtml = function (s) {
    return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
};

window.peHighlight = function (text, query) {
    const safe = window.peEscHtml(text);
    if (!query || !text) return safe;
    const esc = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    return safe.replace(new RegExp(`(${esc})`, 'gi'), '<mark>$1</mark>');
};

// ========================================
// Mobile Drawer Menu Toggle
// ========================================
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('menu-toggle');
    const drawer = document.getElementById('mobile-drawer');
    const overlay = document.getElementById('drawer-overlay');
    const closeBtn = document.getElementById('drawer-close');

    function openDrawer() {
        if (drawer) drawer.classList.add('open');
        if (overlay) overlay.classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function closeDrawer() {
        if (drawer) drawer.classList.remove('open');
        if (overlay) overlay.classList.remove('open');
        document.body.style.overflow = '';
    }

    if (toggle) toggle.addEventListener('click', openDrawer);
    if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
    if (overlay) overlay.addEventListener('click', closeDrawer);

    // Close on Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeDrawer();
    });
});

// ========================================
// Fluid Motion Layer
// - header elevation on scroll
// - back-to-top control
// - image fade-in on load
// ========================================
document.addEventListener('DOMContentLoaded', () => {
    // Sticky navbar: always visible, condenses on scroll.
    const header = document.querySelector('.store-header');
    const backToTop = document.getElementById('back-to-top');

    if (header) {
        /* Reserve space equal to the header's EXPANDED height — never its
           condensed one, or the page would jump upward the moment it shrank.
           When a resize lands while the header is condensed (rotating a phone
           mid-scroll) we expand it just long enough to measure, with
           transitions suppressed so the round trip is never painted. */
        const measureExpanded = () => {
            const condensed = header.classList.contains('is-scrolled');
            if (condensed) header.classList.add('is-measuring');
            header.classList.remove('is-scrolled');

            const height = header.offsetHeight; // forces layout, reads true value

            if (condensed) {
                header.classList.add('is-scrolled');
                void header.offsetHeight; // flush before re-enabling transitions
                header.classList.remove('is-measuring');
            }
            document.documentElement.style.setProperty('--header-h', height + 'px');
        };

        measureExpanded();

        // Breakpoints change the header's height, so re-measure on resize.
        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(measureExpanded, 150);
        }, { passive: true });
    }

    /* Condense/expand thresholds differ on purpose. A single threshold makes the
       header flicker open/shut when the user hovers right at that scroll offset,
       because collapsing the header changes layout, which nudges scrollY back
       across the line. The 40px gap between them absorbs that. */
    const CONDENSE_AT = 60;
    const EXPAND_AT = 20;
    let ticking = false;

    const onScroll = () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => {
            const y = window.scrollY;

            if (header) {
                const condensed = header.classList.contains('is-scrolled');
                if (!condensed && y > CONDENSE_AT) {
                    header.classList.add('is-scrolled');
                } else if (condensed && y < EXPAND_AT) {
                    header.classList.remove('is-scrolled');
                }
            }

            if (backToTop) backToTop.classList.toggle('visible', y > 600);
            ticking = false;
        });
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    backToTop?.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // Image fade-in: only for images still loading — cached images stay visible,
    // so there is never a blank flash.
    document.querySelectorAll('main img').forEach((img) => {
        if (img.complete) return;
        img.classList.add('img-loading');
        const reveal = () => img.classList.replace('img-loading', 'img-loaded');
        img.addEventListener('load', reveal, { once: true });
        img.addEventListener('error', reveal, { once: true }); // never leave a hidden broken image
    });

    // Broken-image fallback: swap any image that fails to load to the placeholder.
    // Replaces the per-render file_exists() disk stat that used to run server-side.
    const PLACEHOLDER = '/images/placeholder.svg';
    document.querySelectorAll('img').forEach((img) => {
        if (img.complete && img.naturalWidth === 0 && !img.src.endsWith(PLACEHOLDER)) {
            img.src = PLACEHOLDER;
        }
    });
});

// 'error' does not bubble, so listen in the capture phase for any image that 404s.
document.addEventListener('error', (e) => {
    const el = e.target;
    if (el && el.tagName === 'IMG' && el.dataset.fallback !== '1' && !el.src.endsWith('/images/placeholder.svg')) {
        el.dataset.fallback = '1';
        el.src = '/images/placeholder.svg';
    }
}, true);

// ========================================
// Toast Notification System
// ========================================
window.showToast = function(message, type = 'success') {
    // Create toast container if it doesn't exist
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.style.position = 'fixed';
        container.style.bottom = '20px';
        container.style.right = '20px';
        container.style.zIndex = '9999';
        container.style.display = 'flex';
        container.style.flexDirection = 'column';
        container.style.gap = '10px';
        document.body.appendChild(container);
    }

    // Create toast element
    const toast = document.createElement('div');
    toast.className = `toast-message ${type}`;
    
    // Icon based on type
    const iconName = type === 'success' ? 'check_circle' : 'info';
    
    toast.innerHTML = `
        <span class="material-symbols-outlined">${iconName}</span>
        <span>${message}</span>
    `;

    // Styling
    toast.style.display = 'flex';
    toast.style.alignItems = 'center';
    toast.style.gap = '8px';
    toast.style.background = type === 'success' ? 'var(--color-rich-black)' : 'var(--color-error)';
    toast.style.color = 'var(--color-pure-white)';
    toast.style.padding = '12px 20px';
    toast.style.borderRadius = '4px';
    toast.style.fontFamily = 'var(--font-sans)';
    toast.style.fontSize = '0.9rem';
    toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
    toast.style.transform = 'translateY(100px)';
    toast.style.opacity = '0';
    toast.style.transition = 'all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55)';

    container.appendChild(toast);

    // Animate in
    setTimeout(() => {
        toast.style.transform = 'translateY(0)';
        toast.style.opacity = '1';
    }, 10);

    // Animate out and remove
    setTimeout(() => {
        toast.style.transform = 'translateY(20px)';
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
};

// ========================================
// Dynamic Real-Time Wishlist Toggle
// ========================================
window.toggleWishlist = async function(productId) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    
    if (!csrfToken) {
        console.error('CSRF token not found');
        return;
    }

    try {
        const response = await fetch('/wishlist/toggle', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json' // Force JSON response
            },
            body: JSON.stringify({ product_id: productId })
        });

        const data = await response.json();

        if (response.ok) {
            // Find all instances of this product's heart icon on the page
            // (could be in a grid, or on the product page itself)
            const btnIcons = document.querySelectorAll(`button[onclick*="toggleWishlist(${productId})"] .material-symbols-outlined`);
            
            btnIcons.forEach(icon => {
                const btn = icon.closest('button');
                btn?.classList.toggle('is-active', data.status === 'added');
                btn?.setAttribute('aria-pressed', data.status === 'added' ? 'true' : 'false');
                if (data.status === 'added') {
                    icon.textContent = 'favorite';
                    icon.style.color = 'var(--color-error)'; // Fill color
                } else {
                    icon.textContent = 'favorite_border';
                    icon.style.color = ''; // Reset to default
                }
            });

            showToast(data.message, 'success');
        } else {
            showToast('Error updating wishlist', 'error');
        }
    } catch (error) {
        console.error('Wishlist error:', error);
        showToast('A network error occurred.', 'error');
    }
};

// ========================================
// WhatsApp order handoff
// Navigation to wa.me goes through the anchor's own href (a top-level navigation,
// which CSP form-action does NOT govern). The "handoff opened" state change is a
// separate same-origin fetch (governed by connect-src 'self'). This intentionally
// replaces the old <form> that redirected off-site — a pattern that CSP
// `form-action 'self'` blocks because the directive also applies to redirect targets.
// ========================================
(function () {
    function markHandoff(markUrl) {
        if (!markUrl) return;
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        try {
            // keepalive lets the POST survive the imminent navigation to wa.me.
            fetch(markUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                keepalive: true,
            }).catch(() => {});
        } catch (e) { /* best-effort: the anchor navigation still proceeds */ }
    }

    // Manual button/link: record the handoff, then let the anchor navigate normally.
    document.addEventListener('click', function (e) {
        const link = e.target.closest('[data-wa-open]');
        if (!link) return;
        markHandoff(link.getAttribute('data-wa-mark'));
    }, true);

    // Auto-open (confirmation page): show the order number for a beat, then open
    // WhatsApp in the same tab — a timed, gesture-less window.open would be blocked.
    document.addEventListener('DOMContentLoaded', function () {
        const auto = document.querySelector('[data-wa-auto]');
        if (!auto) return;
        const url = auto.getAttribute('href');
        const markUrl = auto.getAttribute('data-wa-mark');
        setTimeout(function () {
            markHandoff(markUrl);
            if (url) window.location.href = url;
        }, 1500);
    });

    // Returning via Back (bfcache) should reflect the true post-handoff state.
    window.addEventListener('pageshow', function (e) {
        if (e.persisted && document.querySelector('[data-wa-auto]')) window.location.reload();
    });
})();

// ========================================
// Shop-by-Brand logo strip
// Arrow buttons page the rail horizontally; they hide at each end so users aren't
// offered a control that does nothing. Touch users just swipe (arrows are hidden
// via CSS on coarse pointers).
// ========================================
document.addEventListener('DOMContentLoaded', () => {
    const track = document.getElementById('brand-strip-track');
    const left = document.getElementById('brand-strip-left');
    const right = document.getElementById('brand-strip-right');
    if (!track || !left || !right) return;

    const page = () => Math.max(track.clientWidth * 0.8, 200);

    const syncArrows = () => {
        const maxScroll = track.scrollWidth - track.clientWidth;
        // Nothing to scroll: drop both controls entirely.
        const scrollable = maxScroll > 4;
        left.hidden = !scrollable || track.scrollLeft <= 2;
        right.hidden = !scrollable || track.scrollLeft >= maxScroll - 2;
    };

    left.addEventListener('click', () => track.scrollBy({ left: -page(), behavior: 'smooth' }));
    right.addEventListener('click', () => track.scrollBy({ left: page(), behavior: 'smooth' }));

    track.addEventListener('scroll', syncArrows, { passive: true });
    window.addEventListener('resize', syncArrows);
    syncArrows();
});

// ========================================
// Storefront: rails, mega menus, drawer state, listing filters, product page.
// Each block is a no-op when its markup is absent.
// ========================================
document.addEventListener('DOMContentLoaded', () => {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---- Product rails: arrows page the track, hide at each end. ---- */
    document.querySelectorAll('[data-rail]').forEach((rail) => {
        const track = rail.querySelector('[data-rail-track]');
        const prev = rail.querySelector('[data-rail-prev]');
        const next = rail.querySelector('[data-rail-next]');
        if (!track || !prev || !next) return;

        // Centre the arrows on the product images, not the whole card.
        const media = track.querySelector('.pe-card__media');
        const placeArrows = () => {
            if (media) rail.style.setProperty('--rail-media', (media.offsetHeight / 2) + 'px');
        };

        const sync = () => {
            const max = track.scrollWidth - track.clientWidth;
            prev.hidden = track.scrollLeft <= 4;
            next.hidden = max <= 4 || track.scrollLeft >= max - 4;
        };
        const page = (dir) => track.scrollBy({ left: dir * track.clientWidth * 0.9, behavior: reduced ? 'auto' : 'smooth' });

        prev.addEventListener('click', () => page(-1));
        next.addEventListener('click', () => page(1));
        track.addEventListener('scroll', sync, { passive: true });
        window.addEventListener('resize', () => { placeArrows(); sync(); });
        placeArrows();
        sync();
    });

    /* ---- Mega menus: Escape closes the open panel until the pointer leaves. ---- */
    const nav = document.querySelector('.pe-nav');
    if (nav) {
        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape' || !nav.contains(document.activeElement)) return;
            nav.classList.add('is-dismissed');
            document.activeElement.closest('.pe-nav__item')?.querySelector('.pe-nav__link')?.focus();
        });
        nav.addEventListener('mouseleave', () => nav.classList.remove('is-dismissed'));
        nav.addEventListener('focusout', (e) => {
            if (!nav.contains(e.relatedTarget)) nav.classList.remove('is-dismissed');
        });
    }

    /* ---- Drawer: mirror its state on the menu button. ---- */
    const drawer = document.getElementById('mobile-drawer');
    const menuBtn = document.getElementById('menu-toggle');
    if (drawer && menuBtn) {
        new MutationObserver(() => {
            menuBtn.setAttribute('aria-expanded', drawer.classList.contains('open') ? 'true' : 'false');
        }).observe(drawer, { attributes: true, attributeFilter: ['class'] });
    }

    /* ---- Listing: filters column (hide on desktop, sheet on mobile) + sort. ---- */
    const listing = document.querySelector('[data-listing]');
    if (listing) {
        const filters = listing.querySelector('[data-filters]');
        const toggle = listing.querySelector('[data-filters-toggle]');
        const label = listing.querySelector('[data-filters-label]');
        const scrim = listing.querySelector('.pe-filters__scrim');
        const desktop = window.matchMedia('(min-width: 1024px)');
        const KEY = 'pe:filters-hidden';

        const render = () => {
            if (desktop.matches) {
                const hidden = localStorage.getItem(KEY) === '1';
                listing.classList.toggle('filters-hidden', hidden);
                label.textContent = hidden ? 'Show filters' : 'Hide filters';
                toggle.setAttribute('aria-expanded', hidden ? 'false' : 'true');
                filters.classList.remove('is-open');
                scrim.hidden = true;
                document.body.style.overflow = '';
            } else {
                listing.classList.remove('filters-hidden');
                const open = filters.classList.contains('is-open');
                label.textContent = 'Filters';
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
        };
        const openSheet = (open) => {
            filters.classList.toggle('is-open', open);
            scrim.hidden = !open;
            document.body.style.overflow = open ? 'hidden' : '';
            render();
            if (open) filters.querySelector('[data-filters-close]')?.focus();
            else toggle.focus();
        };

        toggle.addEventListener('click', () => {
            if (desktop.matches) {
                localStorage.setItem(KEY, listing.classList.contains('filters-hidden') ? '0' : '1');
                render();
            } else {
                openSheet(!filters.classList.contains('is-open'));
            }
        });
        listing.querySelectorAll('[data-filters-close]').forEach((el) => el.addEventListener('click', () => openSheet(false)));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && filters.classList.contains('is-open')) openSheet(false);
        });
        desktop.addEventListener('change', render);
        render();

        listing.querySelector('[data-sort-select]')?.addEventListener('change', (e) => e.target.form.submit());
    }

    /* ---- Product gallery: thumbs drive the snap track; dots follow it. ---- */
    document.querySelectorAll('[data-gallery]').forEach((gallery) => {
        const track = gallery.querySelector('[data-gallery-track]');
        const thumbs = Array.from(gallery.querySelectorAll('[data-gallery-thumb]'));
        const dots = Array.from(gallery.querySelectorAll('.pe-gallery__dots span'));
        if (!track) return;

        const show = (i) => track.scrollTo({ left: i * track.clientWidth, behavior: reduced ? 'auto' : 'smooth' });
        const mark = (i) => {
            thumbs.forEach((t, n) => { t.classList.toggle('is-active', n === i); t.setAttribute('aria-selected', n === i ? 'true' : 'false'); });
            dots.forEach((d, n) => d.classList.toggle('is-active', n === i));
        };
        thumbs.forEach((thumb, i) => thumb.addEventListener('click', () => { show(i); mark(i); }));

        let raf = 0;
        track.addEventListener('scroll', () => {
            cancelAnimationFrame(raf);
            raf = requestAnimationFrame(() => mark(Math.round(track.scrollLeft / Math.max(track.clientWidth, 1))));
        }, { passive: true });
    });

    /* ---- Size picker: name the chosen size; explain a missing one. ---- */
    document.querySelectorAll('[data-buy-form]').forEach((form) => {
        const picker = form.querySelector('[data-size-picker]');
        if (!picker) return;
        const current = picker.querySelector('[data-size-current]');
        const hint = picker.querySelector('[data-size-hint]');

        picker.addEventListener('change', (e) => {
            if (e.target.name !== 'variant_id') return;
            current.textContent = e.target.dataset.sizeLabel || e.target.value;
            picker.classList.remove('is-missing');
            hint.hidden = true;
        });

        // The radios are `required`, so the browser blocks the submit; this
        // replaces its generic bubble with a message beside the sizes.
        picker.addEventListener('invalid', (e) => {
            e.preventDefault();
            picker.classList.add('is-missing');
            hint.hidden = false;
            picker.scrollIntoView({ block: 'center', behavior: reduced ? 'auto' : 'smooth' });
        }, true);
    });

    /* ---- Share: native sheet where available, otherwise copy the link. ---- */
    document.querySelectorAll('[data-share]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const data = { title: btn.dataset.shareTitle || document.title, url: window.location.href };
            try {
                if (navigator.share) {
                    await navigator.share(data);
                } else {
                    await navigator.clipboard.writeText(data.url);
                    window.showToast?.('Link copied', 'success');
                }
            } catch (_) { /* share sheet dismissed */ }
        });
    });
});

// Password fields: one "Show" button reveals the password and its confirmation together.
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-reveal-password]');
    if (!btn) return;
    const show = btn.getAttribute('aria-pressed') !== 'true';
    btn.closest('form')
        ?.querySelectorAll('input[name="password"], input[name="password_confirmation"]')
        .forEach((input) => { input.type = show ? 'text' : 'password'; });
    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
    btn.textContent = show ? 'Hide' : 'Show';
});
