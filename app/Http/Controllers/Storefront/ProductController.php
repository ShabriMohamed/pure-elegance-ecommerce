<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Wishlist;
use App\Support\Catalog;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{
    public function show(string $slug)
    {
        $product = Product::with([
            'images',
            'variants' => fn ($q) => $q->where('is_active', true)->orderBy('id'),
            'category',
        ])
            ->withRatings()
            ->where('slug', $slug)
            ->active()
            ->firstOrFail();

        // View counter — don't let it bump the "last updated" timestamp.
        $product->timestamps = false;
        $product->increment('view_count');
        $product->timestamps = true;

        // Breadcrumb: department → … → product's own category.
        $trail = [];
        $node = $product->category ? Catalog::find($product->category->slug) : null;
        while ($node) {
            array_unshift($trail, $node);
            $node = $node->parent_id ? Catalog::flat()->firstWhere('id', $node->parent_id) : null;
        }

        $relatedProducts = Product::active()->forCard()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->orderByDesc('is_featured')->latest()
            ->limit(12)
            ->get();

        $brandProducts = $product->brand
            ? Product::active()->forCard()
                ->where('brand', $product->brand)
                ->where('id', '!=', $product->id)
                ->whereNotIn('id', $relatedProducts->pluck('id'))
                ->latest()
                ->limit(12)
                ->get()
            : collect();

        // Approved reviews for display + summary.
        $reviews = $product->approvedReviews()->with('user')->latest()->paginate(5);
        $reviewCount = (int) ($product->reviews_count ?? $product->approvedReviews()->count());
        $averageRating = (float) ($product->reviews_avg ?? 0);

        // Has the current customer already reviewed this product?
        $userReview = auth()->check()
            ? $product->reviews()->where('user_id', auth()->id())->first()
            : null;

        $wishlistIds = Auth::check()
            ? Wishlist::where('user_id', Auth::id())->pluck('product_id')->toArray()
            : [];

        return view('storefront.product', compact(
            'product', 'trail', 'relatedProducts', 'brandProducts', 'reviews',
            'reviewCount', 'averageRating', 'userReview', 'wishlistIds'
        ));
    }
}
