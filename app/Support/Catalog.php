<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Read model of the storefront catalogue shared by the header mega-menus, the
 * footer brand directory, the homepage and the listing filters.
 *
 * Two queries build everything (active categories + per-category product counts),
 * and results are memoised for the request, so the layout and the page can both
 * ask without paying twice.
 */
class Catalog
{
    private static ?Collection $tree = null;

    private static ?Collection $brands = null;

    private static ?bool $hasSale = null;

    /** The application instance the memo belongs to; a new one (next test, Octane request) starts clean. */
    private static ?object $owner = null;

    private static function memo(): void
    {
        $app = app();
        if (self::$owner !== $app) {
            self::$owner = $app;
            self::flush();
        }
    }

    /** Forget everything memoised (also call after editing categories mid-request). */
    public static function flush(): void
    {
        self::$tree = null;
        self::$brands = null;
        self::$hasSale = null;
    }

    /**
     * Active root categories (sort order), each node carrying:
     *   ->product_count  products in its whole subtree
     *   ->nodes          its active children, recursively, in sort order
     */
    public static function tree(): Collection
    {
        self::memo();
        if (self::$tree !== null) {
            return self::$tree;
        }

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name', 'slug', 'gender', 'icon', 'sort_order']);

        $direct = Product::where('is_active', true)
            ->selectRaw('category_id, COUNT(*) as cnt')
            ->groupBy('category_id')
            ->pluck('cnt', 'category_id');

        $byParent = $categories->groupBy(fn ($c) => $c->parent_id ?? 0);

        $build = function ($parentId) use (&$build, $byParent, $direct) {
            return $byParent->get($parentId, collect())->map(function ($node) use ($build, $direct) {
                $node->nodes = $build($node->id);
                $node->product_count = (int) ($direct[$node->id] ?? 0) + $node->nodes->sum('product_count');

                return $node;
            })->values();
        };

        return self::$tree = $build(0);
    }

    /** Flat list of every active category node, depth-first. */
    public static function flat(): Collection
    {
        $out = collect();
        $walk = function ($nodes) use (&$walk, $out) {
            foreach ($nodes as $node) {
                $out->push($node);
                $walk($node->nodes);
            }
        };
        $walk(self::tree());

        return $out;
    }

    public static function find(string $slug): ?Category
    {
        return self::flat()->firstWhere('slug', $slug);
    }

    /** Ids of a node and every descendant. */
    public static function subtreeIds(Category $node): array
    {
        $ids = [$node->id];
        foreach ($node->nodes ?? [] as $child) {
            $ids = array_merge($ids, self::subtreeIds($child));
        }

        return $ids;
    }

    /** Root department by slug ("men", "women"), or null. */
    public static function department(string $slug): ?Category
    {
        return self::tree()->firstWhere('slug', $slug);
    }

    /**
     * Brands on active products: collection of objects {name, slug, count, genders[]},
     * most-stocked first.
     */
    public static function brands(): Collection
    {
        self::memo();
        if (self::$brands !== null) {
            return self::$brands;
        }

        $rows = Product::where('is_active', true)
            ->whereNotNull('brand')
            ->where('brand', '!=', '')
            ->selectRaw('brand, gender, category_id, COUNT(*) as cnt')
            ->groupBy('brand', 'gender', 'category_id')
            ->get();

        // Products sit on specific categories ("Sneakers", "Fragrances"), which is
        // exactly the level a brand directory reads best at.
        $flat = self::flat()->keyBy('id');
        $sectionOf = fn ($id) => $flat->get($id);

        return self::$brands = $rows->groupBy('brand')->map(function ($group, $name) use ($sectionOf, $flat) {
            $sections = $group->groupBy(fn ($r) => $sectionOf($r->category_id)?->slug)
                ->filter(fn ($g, $slug) => $slug !== '')
                ->map(function ($g, $slug) use ($sectionOf) {
                    $node = $sectionOf($g->first()->category_id);

                    return (object) ['slug' => $slug, 'name' => $node->name, 'count' => (int) $g->sum('cnt')];
                })
                ->sortByDesc('count')->values();

            // Men's and women's "Clothing" are different pages; when a brand has
            // both, name the department so the directory doesn't list it twice.
            $dupes = $sections->countBy('name')->filter(fn ($n) => $n > 1);
            $sections->each(function ($section) use ($dupes, $flat) {
                if (! $dupes->has($section->name)) {
                    return;
                }
                $root = $flat->firstWhere('slug', $section->slug);
                while ($root && $root->parent_id && $flat->has($root->parent_id)) {
                    $root = $flat->get($root->parent_id);
                }
                if ($root && $root->slug !== $section->slug) {
                    $section->name = $root->name . '’s ' . mb_strtolower($section->name);
                }
            });

            return (object) [
                'name' => $name,
                'count' => (int) $group->sum('cnt'),
                'genders' => $group->pluck('gender')->unique()->values()->all(),
                'sections' => $sections,
            ];
        })->sortBy([['count', 'desc'], ['name', 'asc']])->values();
    }

    /** Whether any active product is currently discounted. */
    public static function hasSale(): bool
    {
        self::memo();

        return self::$hasSale ??= Product::onSale()->exists();
    }
}
