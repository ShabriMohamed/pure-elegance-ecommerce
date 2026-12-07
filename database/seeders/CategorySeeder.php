<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Seeds the storefront category tree (Men / Women / Sale and their sub- and
 * sub-subcategories). Idempotent: rows are matched on slug, so re-running it
 * updates existing categories in place and keeps their ids (and any products
 * already assigned to them).
 *
 * Icons are Material Symbols names from the storefront's allowed list.
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            [
                'name' => 'Men', 'slug' => 'men', 'gender' => 'men', 'icon' => 'man',
                'children' => [
                    ['name' => 'Clothing', 'slug' => 'men-clothing', 'icon' => 'checkroom', 'children' => [
                        ['name' => 'T-Shirts & Polos', 'slug' => 'men-t-shirts-polos'],
                        ['name' => 'Shorts', 'slug' => 'men-shorts'],
                        ['name' => 'Shirts', 'slug' => 'men-shirts'],
                    ]],
                    ['name' => 'Footwear', 'slug' => 'men-footwear', 'icon' => 'steps', 'children' => [
                        ['name' => 'Sneakers', 'slug' => 'men-sneakers'],
                        ['name' => 'Loafers', 'slug' => 'men-loafers'],
                    ]],
                    ['name' => 'Watches', 'slug' => 'men-watches', 'icon' => 'watch'],
                    ['name' => 'Accessories', 'slug' => 'men-accessories', 'icon' => 'diamond', 'children' => [
                        ['name' => 'Wallets', 'slug' => 'men-wallets'],
                        ['name' => 'Belts', 'slug' => 'men-belts'],
                        ['name' => 'Caps', 'slug' => 'men-caps'],
                        ['name' => 'Socks', 'slug' => 'men-socks'],
                        ['name' => 'Sunglasses', 'slug' => 'men-sunglasses'],
                        ['name' => 'Bags', 'slug' => 'men-bags'],
                        ['name' => 'Fragrances', 'slug' => 'men-fragrances'],
                    ]],
                    ['name' => 'Tech', 'slug' => 'men-tech', 'icon' => 'headphones'],
                ],
            ],
            [
                'name' => 'Women', 'slug' => 'women', 'gender' => 'women', 'icon' => 'woman',
                'children' => [
                    ['name' => 'Clothing', 'slug' => 'women-clothing', 'icon' => 'checkroom', 'children' => [
                        ['name' => 'T-Shirts & Tops', 'slug' => 'women-t-shirts-tops'],
                        ['name' => 'Shirts & Blouses', 'slug' => 'women-shirts-blouses'],
                        ['name' => 'Dresses', 'slug' => 'women-dresses'],
                    ]],
                    ['name' => 'Bags', 'slug' => 'women-bags', 'icon' => 'shopping_bag'],
                    ['name' => 'Watches', 'slug' => 'women-watches', 'icon' => 'watch'],
                    ['name' => 'Accessories', 'slug' => 'women-accessories', 'icon' => 'diamond', 'children' => [
                        ['name' => 'Belts', 'slug' => 'women-belts'],
                        ['name' => 'Sunglasses', 'slug' => 'women-sunglasses'],
                        ['name' => 'Fragrances', 'slug' => 'women-fragrances'],
                    ]],
                    ['name' => 'Beauty Store', 'slug' => 'women-beauty-store', 'icon' => 'health_and_beauty', 'children' => [
                        ['name' => 'Skin Care', 'slug' => 'women-skin-care'],
                        ['name' => 'Makeup', 'slug' => 'women-makeup'],
                    ]],
                    ['name' => 'Tech', 'slug' => 'women-tech', 'icon' => 'headphones'],
                ],
            ],
            [
                'name' => 'Sale', 'slug' => 'sale', 'gender' => 'unisex', 'icon' => 'sell',
                'description' => 'Up to 60% off on selected items',
            ],
        ];

        foreach ($tree as $order => $node) {
            $this->seedNode($node, null, $node['gender'], $order + 1);
        }
    }

    private function seedNode(array $node, ?int $parentId, string $gender, int $sortOrder): void
    {
        $attributes = [
            'name' => $node['name'],
            'parent_id' => $parentId,
            'gender' => $gender,
            'sort_order' => $sortOrder,
            'is_active' => true,
        ];
        foreach (['icon', 'description'] as $optional) {
            if (isset($node[$optional])) {
                $attributes[$optional] = $node[$optional];
            }
        }

        $category = Category::updateOrCreate(['slug' => $node['slug']], $attributes);

        foreach ($node['children'] ?? [] as $i => $child) {
            $this->seedNode($child, $category->id, $gender, $i + 1);
        }
    }
}
