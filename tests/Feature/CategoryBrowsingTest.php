<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryBrowsingTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_tiles_second_level_departments_with_subtree_counts(): void
    {
        // 3-level tree mirroring the real catalog: Men > Clothing > Shirts (product on leaf).
        $parent = Category::factory()->create(['name' => 'Men Section', 'sort_order' => 1]);
        $child = Category::factory()->create(['name' => 'Clothing Sub', 'parent_id' => $parent->id]);
        $leaf = Category::factory()->create(['name' => 'Shirts Leaf', 'parent_id' => $child->id]);
        Product::factory()->create(['category_id' => $leaf->id]);

        // A department whose whole subtree is empty gets no tile at all.
        $empty = Category::factory()->create(['name' => 'Empty Section', 'sort_order' => 2]);
        Category::factory()->create(['name' => 'Empty Child', 'parent_id' => $empty->id]);

        $response = $this->get('/');

        $response->assertOk();
        // The 2nd level is the browsable department, so it is what gets tiled,
        // labelled with its parent and the product count of its whole subtree.
        $response->assertSee('<span class="pe-tile__name">Clothing Sub</span>', false);
        $response->assertSee('Men Section · 1 piece');
        $response->assertSee('/category/' . $child->slug, false);
        $response->assertDontSee('<span class="pe-tile__name">Shirts Leaf</span>', false); // the 3rd level is not tiled
        $response->assertDontSee('<span class="pe-tile__name">Empty Child</span>', false);
        $response->assertDontSee('<span class="pe-tile__name">Empty Section</span>', false);
    }

    public function test_stocked_top_level_category_without_children_is_tiled_itself(): void
    {
        // Fallback for a flat catalog: with nothing at the second level to tile,
        // the top-level category has to stand in for itself or it would vanish.
        $flat = Category::factory()->create(['name' => 'Standalone Dept']);
        Product::factory()->create(['category_id' => $flat->id]);

        $this->get('/')
            ->assertOk()
            ->assertSee('<span class="pe-tile__name">Standalone Dept</span>', false)
            ->assertSee('/category/' . $flat->slug, false);
    }

    public function test_department_tiles_are_labelled_by_parent_so_duplicates_stay_distinct(): void
    {
        // "Clothing" exists under both Men and Women in the real catalog; without
        // the parent label the two tiles would be indistinguishable.
        $men = Category::factory()->create(['name' => 'Men', 'sort_order' => 1]);
        $women = Category::factory()->create(['name' => 'Women', 'sort_order' => 2]);
        $menClothing = Category::factory()->create(['name' => 'Clothing', 'parent_id' => $men->id]);
        $womenClothing = Category::factory()->create(['name' => 'Clothing', 'parent_id' => $women->id]);
        Product::factory()->create(['category_id' => $menClothing->id]);
        Product::factory()->create(['category_id' => $womenClothing->id]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Men · 1 piece');
        $response->assertSee('Women · 1 piece');
        $response->assertSee('/category/' . $menClothing->slug, false);
        $response->assertSee('/category/' . $womenClothing->slug, false);
    }

    public function test_sale_is_not_tiled_but_the_spotlight_becomes_the_sale_edit(): void
    {
        // The Sale category never has products assigned; sale lives in the nav and
        // the spotlight rail, never as an empty category tile.
        Category::factory()->create(['name' => 'Sale', 'slug' => 'sale', 'sort_order' => 3]);
        $leaf = Category::factory()->create(['name' => 'Some Leaf']);
        // Four live discounts are enough to turn the spotlight into the sale edit.
        Product::factory()->count(4)->onSale()->create(['category_id' => $leaf->id]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('<span class="pe-tile__name">Sale</span>', false);
        $response->assertDontSee('/category/sale', false);
        $response->assertSee('The <em>sale</em> edit', false);
    }

    public function test_spotlight_shows_featured_pieces_when_nothing_is_discounted(): void
    {
        Category::factory()->create(['name' => 'Sale', 'slug' => 'sale']);
        $leaf = Category::factory()->create(['name' => 'Some Leaf']);
        Product::factory()->featured()->create(['category_id' => $leaf->id]); // full price

        $this->get('/')->assertOk()
            ->assertDontSee('<span class="pe-tile__name">Sale</span>', false)
            ->assertDontSee('The <em>sale</em> edit', false)
            ->assertSee('Featured <em>pieces</em>', false);
    }

    public function test_parent_category_page_aggregates_descendant_products(): void
    {
        $parent = Category::factory()->create(['slug' => 'men-section']);
        $child = Category::factory()->create(['parent_id' => $parent->id]);
        $leaf = Category::factory()->create(['parent_id' => $child->id]);
        $product = Product::factory()->create(['category_id' => $leaf->id, 'name' => 'Grandchild Polo']);

        $this->get('/category/men-section')
            ->assertOk()
            ->assertSee('Grandchild Polo'); // product 2 levels down is included

        // Leaf page still shows its own products.
        $this->get("/category/{$leaf->slug}")
            ->assertOk()
            ->assertSee('Grandchild Polo');
    }
}
