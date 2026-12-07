<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Product;
use App\Models\Wishlist;
use App\Support\Catalog;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    /** Rail length: enough to scroll past a desktop viewport, cheap to render. */
    private const RAIL = 12;

    /** "Under 50K" rail cut-off, in the shop currency. */
    public const BUDGET = 50000;

    public function index()
    {
        // ---- Hero banners (admin-managed; the view supplies a curated fallback set)
        $banners = Banner::where('is_active', true)
            ->where('position', 'hero')
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderBy('sort_order')
            ->get();

        // ---- Dark offer panel: live discounts when there are enough to fill a rail,
        // otherwise the featured edit. The view titles it accordingly.
        $saleProducts = Product::onSale()->forCard()
            ->orderByRaw('(price - sale_price) / price desc')
            ->take(self::RAIL)->get();

        $spotlightIsSale = $saleProducts->count() >= 4;
        $spotlightProducts = $spotlightIsSale
            ? $saleProducts
            : Product::featured()->forCard()->latest()->take(self::RAIL)->get();

        $newArrivals = Product::newArrivals()->forCard()->take(self::RAIL)->get();
        if ($newArrivals->isEmpty()) {
            $newArrivals = Product::active()->forCard()->latest()->take(self::RAIL)->get();
        }

        $budgetProducts = Product::active()->forCard()
            ->whereRaw('CASE WHEN sale_price IS NOT NULL AND sale_price < price THEN sale_price ELSE price END < ?', [self::BUDGET])
            ->orderByDesc('is_featured')->orderByDesc('view_count')->latest()
            ->take(self::RAIL)->get();

        // ---- Category tiles: second-level categories that have stock, each shown
        // with the newest product image from its subtree.
        $tileNodes = collect();
        foreach (Catalog::tree() as $department) {
            // A flat catalogue (products straight on a top-level category) tiles the
            // category itself, or it would vanish from the page.
            if ($department->nodes->isEmpty() && $department->product_count > 0) {
                $department->department = null;
                $tileNodes->push($department);
                continue;
            }
            foreach ($department->nodes as $node) {
                if ($node->product_count > 0) {
                    $node->department = $department->name;
                    $tileNodes->push($node);
                }
            }
        }
        // Largest first, so the most browsable departments lead.
        $tileNodes = $tileNodes->sortByDesc('product_count')->take(10)->values();

        $categoryTiles = $tileNodes->map(function ($node) {
            $cover = Product::active()
                ->whereIn('category_id', Catalog::subtreeIds($node))
                ->whereHas('primaryImage')
                ->with('primaryImage')
                ->orderByDesc('is_featured')->latest()
                ->first();

            return (object) [
                'name' => $node->name,
                'department' => $node->department,
                'slug' => $node->slug,
                'count' => $node->product_count,
                'image' => $cover?->primary_image_url,
            ];
        });

        // ---- Brands: tile strip of every label, then a rail for the four deepest.
        $brands = Catalog::brands();

        // Logo per brand: an upload from Admin → Brands wins; otherwise a file named after
        // the brand slug in public/images/brands (svg, webp or png); otherwise none (typeset name).
        $uploaded = Brand::whereNotNull('logo_path')->get()->mapWithKeys(fn ($b) => [$b->name => $b->logo_url]);
        $brandLogos = $brands->mapWithKeys(function ($brand) use ($uploaded) {
            if ($uploaded->has($brand->name)) {
                return [$brand->name => $uploaded[$brand->name]];
            }
            $slug = \Illuminate\Support\Str::slug($brand->name);
            foreach (['svg', 'webp', 'png'] as $ext) {
                if (is_file(public_path("images/brands/{$slug}.{$ext}"))) {
                    return [$brand->name => asset("images/brands/{$slug}.{$ext}")];
                }
            }

            return [$brand->name => null];
        });
        $brandRails = $brands->take(4)->map(fn ($brand) => (object) [
            'name' => $brand->name,
            'count' => $brand->count,
            'products' => Product::active()->forCard()->where('brand', $brand->name)
                ->orderByDesc('is_featured')->orderByDesc('is_new_arrival')->latest()
                ->take(self::RAIL)->get(),
        ])->filter(fn ($rail) => $rail->products->count() >= 4)->values();

        $wishlistIds = Auth::check()
            ? Wishlist::where('user_id', Auth::id())->pluck('product_id')->toArray()
            : [];

        return view('storefront.home', compact(
            'banners',
            'spotlightIsSale',
            'spotlightProducts',
            'newArrivals',
            'budgetProducts',
            'categoryTiles',
            'brands',
            'brandLogos',
            'brandRails',
            'wishlistIds',
        ));
    }
}
