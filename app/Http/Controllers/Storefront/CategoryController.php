<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Wishlist;
use App\Support\Catalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Every product listing — department, category, brand, new arrivals, sale and the
 * full catalogue — runs through one pipeline: a base scope for the page, then the
 * shopper's filters (sub-category, brand, gender, price) and sort, all as plain GET
 * parameters so every filtered view is a shareable, back-button-safe URL.
 *
 * Facet counts are computed against the base scope plus every *other* active
 * filter, so each option shows how many results choosing it would give.
 */
class CategoryController extends Controller
{
    private const PER_PAGE = 24;

    /** Effective selling price: the sale price when it undercuts the list price. */
    private const PRICE_SQL = 'CASE WHEN sale_price IS NOT NULL AND sale_price < price THEN sale_price ELSE price END';

    public const PRICE_BANDS = [
        'under-25k' => ['label' => 'Under LKR 25,000', 'min' => null, 'max' => 25000],
        '25k-50k' => ['label' => 'LKR 25,000 – 50,000', 'min' => 25000, 'max' => 50000],
        '50k-100k' => ['label' => 'LKR 50,000 – 100,000', 'min' => 50000, 'max' => 100000],
        '100k-250k' => ['label' => 'LKR 100,000 – 250,000', 'min' => 100000, 'max' => 250000],
        'over-250k' => ['label' => 'Over LKR 250,000', 'min' => 250000, 'max' => null],
    ];

    /** Shortcut bands linked from the header and homepage; accepted as filters but
        not listed in the facet, since they overlap the bands above. */
    public const PRICE_SHORTCUTS = [
        'under-50k' => ['label' => 'Under LKR 50,000', 'min' => null, 'max' => 50000],
    ];

    public const SORTS = [
        'featured' => 'Featured',
        'newest' => 'Newest',
        'price-asc' => 'Price: low to high',
        'price-desc' => 'Price: high to low',
        'popular' => 'Most viewed',
    ];

    private const GENDERS = ['men' => 'Men', 'women' => 'Women', 'unisex' => 'Unisex'];

    /** /categories — the whole catalogue, optionally narrowed by ?gender= or ?brand=. */
    public function index(Request $request)
    {
        $brand = $request->string('brand')->toString();
        $gender = $request->string('gender')->toString();

        $title = match (true) {
            $brand !== '' => $brand,
            $gender === 'men' => "Men's collection",
            $gender === 'women' => "Women's collection",
            default => 'All products',
        };

        return $this->listing($request, [
            'title' => $title,
            'base' => fn (Builder $q) => $q,
            'facetRoot' => null,
        ]);
    }

    /** /category/{slug} — a department or category, including its whole subtree. */
    public function show(Request $request, string $slug)
    {
        $node = Catalog::find($slug);
        abort_unless($node, 404);

        $category = Category::findOrFail($node->id);
        $ids = Catalog::subtreeIds($node);

        // Breadcrumb trail of ancestors, root first.
        $trail = [];
        $parentId = $node->parent_id;
        while ($parentId && ($parent = Catalog::flat()->firstWhere('id', $parentId))) {
            array_unshift($trail, $parent);
            $parentId = $parent->parent_id;
        }

        return $this->listing($request, [
            'title' => $node->name,
            'eyebrow' => $trail ? end($trail)->name : null,
            'category' => $category,
            'trail' => $trail,
            'base' => fn (Builder $q) => $q->whereIn('category_id', $ids),
            'facetRoot' => $node,
        ]);
    }

    public function sale(Request $request)
    {
        return $this->listing($request, [
            'title' => 'Sale',
            'base' => fn (Builder $q) => $q->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price'),
            'facetRoot' => null,
            'defaultSort' => 'price-desc',
        ]);
    }

    public function newArrivals(Request $request)
    {
        return $this->listing($request, [
            'title' => 'New arrivals',
            'base' => fn (Builder $q) => $q->where('is_new_arrival', true),
            'facetRoot' => null,
            'defaultSort' => 'newest',
        ]);
    }

    // ------------------------------------------------------------------ pipeline

    private function listing(Request $request, array $page)
    {
        $filters = [
            'cat' => $request->string('cat')->toString() ?: null,
            'brand' => $request->string('brand')->toString() ?: null,
            'gender' => array_key_exists($request->string('gender')->toString(), self::GENDERS) ? $request->string('gender')->toString() : null,
            'price' => array_key_exists($request->string('price')->toString(), self::PRICE_BANDS + self::PRICE_SHORTCUTS) ? $request->string('price')->toString() : null,
        ];
        $sort = array_key_exists($request->string('sort')->toString(), self::SORTS)
            ? $request->string('sort')->toString()
            : ($page['defaultSort'] ?? 'featured');

        // Sub-category options: the children of this page's category, or the
        // departments on catalogue-wide pages.
        $facetNodes = $page['facetRoot'] ? $page['facetRoot']->nodes : Catalog::tree();
        $facetNodes = $facetNodes->filter(fn ($n) => $n->product_count > 0)->values();
        $catNode = $filters['cat'] ? $facetNodes->firstWhere('slug', $filters['cat']) : null;
        if (! $catNode) {
            $filters['cat'] = null;
        }

        $scoped = function (?string $except = null) use ($page, $filters, $catNode) {
            $q = Product::query()->where('is_active', true);
            $page['base']($q);
            $this->applyFilters($q, $filters, $catNode, $except);

            return $q;
        };

        $query = $scoped()->forCard();
        $this->applySort($query, $sort);
        $products = $query->paginate(self::PER_PAGE)->withQueryString();

        // ---- facets
        $catCounts = $scoped('cat')->selectRaw('category_id, COUNT(*) as cnt')->groupBy('category_id')->pluck('cnt', 'category_id');
        $categoryFacet = $facetNodes->map(fn ($n) => (object) [
            'slug' => $n->slug,
            'name' => $n->name,
            'count' => collect(Catalog::subtreeIds($n))->sum(fn ($id) => (int) ($catCounts[$id] ?? 0)),
        ])->filter(fn ($o) => $o->count > 0)->values();

        $brandFacet = $scoped('brand')->whereNotNull('brand')->where('brand', '!=', '')
            ->selectRaw('brand, COUNT(*) as cnt')->groupBy('brand')->orderBy('brand')
            ->pluck('cnt', 'brand');

        $genderCounts = $scoped('gender')->selectRaw('gender, COUNT(*) as cnt')->groupBy('gender')->pluck('cnt', 'gender');
        $genderFacet = collect(self::GENDERS)
            ->map(fn ($label, $key) => (object) ['key' => $key, 'label' => $label, 'count' => (int) ($genderCounts[$key] ?? 0)])
            ->filter(fn ($o) => $o->count > 0)->values();

        $priceSelects = collect(self::PRICE_BANDS)->map(function ($band, $key) {
            $cond = collect([
                $band['min'] !== null ? '(' . self::PRICE_SQL . ') >= ' . (int) $band['min'] : null,
                $band['max'] !== null ? '(' . self::PRICE_SQL . ') < ' . (int) $band['max'] : null,
            ])->filter()->implode(' AND ');

            return 'SUM(CASE WHEN ' . $cond . ' THEN 1 ELSE 0 END) as `' . $key . '`';
        })->implode(', ');
        $priceRow = (array) ($scoped('price')->selectRaw($priceSelects)->toBase()->first() ?? []);
        $priceFacet = collect(self::PRICE_BANDS)
            ->map(fn ($band, $key) => (object) ['key' => $key, 'label' => $band['label'], 'count' => (int) ($priceRow[$key] ?? 0)])
            ->filter(fn ($o) => $o->count > 0)->values();

        $wishlistIds = Auth::check()
            ? Wishlist::where('user_id', Auth::id())->pluck('product_id')->toArray()
            : [];

        $activeFilters = collect([
            'cat' => $catNode?->name,
            'brand' => $filters['brand'],
            'gender' => $filters['gender'] ? self::GENDERS[$filters['gender']] : null,
            'price' => $filters['price'] ? (self::PRICE_BANDS + self::PRICE_SHORTCUTS)[$filters['price']]['label'] : null,
        ])->filter();

        return view('storefront.category', [
            'products' => $products,
            'wishlistIds' => $wishlistIds,
            'pageTitle' => $page['title'],
            'eyebrow' => $page['eyebrow'] ?? null,
            'category' => $page['category'] ?? null,
            'trail' => $page['trail'] ?? [],
            'filters' => $filters,
            'activeFilters' => $activeFilters,
            'sort' => $sort,
            'sorts' => self::SORTS,
            'categoryFacet' => $categoryFacet,
            'brandFacet' => $brandFacet,
            'genderFacet' => $genderFacet,
            'priceFacet' => $priceFacet,
        ]);
    }

    private function applyFilters(Builder $q, array $filters, ?Category $catNode, ?string $except): void
    {
        if ($except !== 'cat' && $catNode) {
            $q->whereIn('category_id', Catalog::subtreeIds($catNode));
        }
        if ($except !== 'brand' && $filters['brand']) {
            $q->where('brand', $filters['brand']);
        }
        if ($except !== 'gender' && $filters['gender']) {
            $q->where('gender', $filters['gender']);
        }
        if ($except !== 'price' && $filters['price']) {
            $band = (self::PRICE_BANDS + self::PRICE_SHORTCUTS)[$filters['price']];
            if ($band['min'] !== null) {
                $q->whereRaw('(' . self::PRICE_SQL . ') >= ?', [$band['min']]);
            }
            if ($band['max'] !== null) {
                $q->whereRaw('(' . self::PRICE_SQL . ') < ?', [$band['max']]);
            }
        }
    }

    private function applySort(Builder $q, string $sort): void
    {
        match ($sort) {
            'newest' => $q->latest()->orderByDesc('id'),
            'price-asc' => $q->orderByRaw(self::PRICE_SQL . ' asc')->orderByDesc('id'),
            'price-desc' => $q->orderByRaw(self::PRICE_SQL . ' desc')->orderByDesc('id'),
            'popular' => $q->orderByDesc('view_count')->orderByDesc('id'),
            default => $q->orderByDesc('is_featured')->orderByDesc('is_new_arrival')->latest()->orderByDesc('id'),
        };
    }
}
