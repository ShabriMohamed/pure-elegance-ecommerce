<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use RuntimeException;
use Throwable;

/**
 * Seeds the client's branded catalogue from the photos in /Products/<Brand>/.
 *
 * Each product's photos are re-encoded to WebP (max 1600px wide, like ImageService)
 * into storage/app/public/products/<slug>-<n>.webp; the first photo is the primary.
 *
 * Idempotent: products are matched on SKU (built from the manufacturer article code
 * in the client's file names), and their images and size variants are rebuilt on
 * every run.
 *
 * PRICES AND STOCK ARE PLACEHOLDERS — indicative LKR retail estimates — until the
 * client supplies real figures.
 */
class ProductSeeder extends Seeder
{
    private const SOURCE_DIR = 'Products';

    private const SHOE_SIZES = ['EU 40', 'EU 41', 'EU 42', 'EU 43', 'EU 44', 'EU 45'];

    private const APPAREL_SIZES = ['S', 'M', 'L', 'XL'];

    public function run(): void
    {
        $source = base_path(self::SOURCE_DIR);
        if (! is_dir($source)) {
            $this->command?->warn('ProductSeeder: ' . self::SOURCE_DIR . '/ folder not found — skipping branded catalogue.');

            return;
        }

        // Some source photos are 3840x4800 AVIFs; GD needs ~75 MB to decode one.
        ini_set('memory_limit', '1024M');

        $manager = new ImageManager(new Driver());
        $categories = Category::pluck('id', 'slug');
        $count = 0;

        foreach ($this->catalogue() as $data) {
            $categoryId = $categories[$data['category']]
                ?? throw new RuntimeException("ProductSeeder: unknown category slug '{$data['category']}' — run CategorySeeder first.");

            $sizes = match ($data['sizes'] ?? null) {
                'shoe' => self::SHOE_SIZES,
                'apparel' => self::APPAREL_SIZES,
                default => [],
            };
            $perSizeStock = 4;

            $product = Product::withTrashed()->updateOrCreate(
                ['sku' => $data['sku']],
                [
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'brand' => $data['brand'],
                    'category_id' => $categoryId,
                    'gender' => $data['gender'],
                    'price' => $data['price'],
                    'sale_price' => $data['sale_price'] ?? null,
                    'short_description' => $data['short'],
                    'description' => $data['description'],
                    'stock_quantity' => $sizes ? $perSizeStock * count($sizes) : ($data['stock'] ?? 8),
                    'is_active' => true,
                    'is_featured' => $data['featured'] ?? false,
                    'is_new_arrival' => $data['new'] ?? false,
                    'meta_title' => "{$data['name']} | {$data['brand']}",
                    'meta_description' => $data['short'],
                    'deleted_at' => null,
                ]
            );

            $this->syncImages($product, $data['images'], $source, $manager);
            $this->syncVariants($product, $sizes, $perSizeStock);
            $count++;
        }

        $this->command?->info("ProductSeeder: {$count} branded products seeded (prices/stock are placeholders).");
    }

    private function syncImages(Product $product, array $files, string $source, ImageManager $manager): void
    {
        $disk = Storage::disk('public');

        foreach ($product->images as $old) {
            $disk->delete($old->image_path);
        }
        $product->images()->delete();

        foreach (array_values($files) as $i => $relative) {
            $file = $source . DIRECTORY_SEPARATOR . $relative;
            if (! is_file($file)) {
                $this->command?->warn("ProductSeeder: missing image {$relative} for {$product->sku}");
                continue;
            }

            $path = 'products/' . $product->slug . '-' . ($i + 1) . '.webp';
            try {
                $image = $manager->read($file);
                if ($image->width() > 1600) {
                    $image->scaleDown(width: 1600);
                }
                $disk->put($path, (string) $image->toWebp(82));
            } catch (Throwable $e) {
                $this->command?->warn("ProductSeeder: could not process {$relative}: {$e->getMessage()}");
                continue;
            }

            $product->images()->create([
                'image_path' => $path,
                'alt_text' => $product->brand . ' ' . $product->name . ($i > 0 ? ' — view ' . ($i + 1) : ''),
                'sort_order' => $i,
                'is_primary' => $i === 0,
            ]);
        }
    }

    private function syncVariants(Product $product, array $sizes, int $perSizeStock): void
    {
        $product->variants()->whereNotIn('size', $sizes)->delete();

        foreach ($sizes as $size) {
            $product->variants()->updateOrCreate(
                ['size' => $size, 'color' => null],
                [
                    'sku' => $product->sku . '-' . preg_replace('/\W+/', '', $size),
                    'stock_quantity' => $perSizeStock,
                    'price_adjustment' => 0,
                    'is_active' => true,
                ]
            );
        }
    }

    /**
     * The catalogue, one entry per product. Image paths are relative to /Products.
     */
    private function catalogue(): array
    {
        return [
            // ---------------------------------------------------------------- Adidas
            [
                'brand' => 'Adidas', 'name' => 'Corduroy Baseball Cap', 'slug' => 'adidas-corduroy-baseball-cap',
                'sku' => 'ADI-KR6755', 'category' => 'men-caps', 'gender' => 'men', 'price' => 9900,
                'short' => 'Brown corduroy six-panel cap with embroidered Trefoil.',
                'description' => 'A relaxed six-panel baseball cap in soft brown corduroy, finished with a tonal embroidered Trefoil logo and a curved brim. Adjustable strap at the back.',
                'images' => ['Adiddas/Cappellino_da_baseball_Corduroy_Marrone_KR6755_01_00_standard.avif'],
            ],
            [
                'brand' => 'Adidas', 'name' => 'Lightblaze Sneakers', 'slug' => 'adidas-lightblaze-sneakers',
                'sku' => 'ADI-HQ9344', 'category' => 'men-sneakers', 'gender' => 'men', 'price' => 29900, 'sizes' => 'shoe',
                'short' => 'Retro-futuristic runner with a sculpted, lightweight sole.',
                'description' => 'Layered mesh and synthetic overlays in white, grey and navy sit on a chunky Lightstrike midsole with a blue gradient heel. A Y2K-inspired runner built for everyday wear.',
                'images' => ['Adiddas/SCARPE_LIGHTBLAZE_Bianco_HQ9344_HM1.avif'], 'new' => true,
            ],
            [
                'brand' => 'Adidas', 'name' => 'Jabbar Hi Sneakers', 'slug' => 'adidas-jabbar-hi-sneakers',
                'sku' => 'ADI-JS2155', 'category' => 'men-sneakers', 'gender' => 'men', 'price' => 39900, 'sizes' => 'shoe',
                'short' => 'Basketball-heritage high-top in white leather with royal blue stripes.',
                'description' => 'A high-top silhouette from the archives: smooth white leather upper, bold royal blue 3-Stripes, suede heel accents and a vintage off-white cupsole.',
                'images' => ['Adiddas/Scarpe_Jabbar_Hi_Bianco_JS2155_01_00_standard.avif'],
            ],
            [
                'brand' => 'Adidas', 'name' => 'Samba OG Sneakers', 'slug' => 'adidas-samba-og-sneakers',
                'sku' => 'ADI-B75806', 'category' => 'men-sneakers', 'gender' => 'unisex', 'price' => 37900, 'sizes' => 'shoe',
                'short' => 'The icon: white leather, black 3-Stripes and a gum sole.',
                'description' => 'Born on the indoor pitch, the Samba OG pairs a soft white leather upper with black serrated 3-Stripes, a grey suede T-toe overlay and the signature gum rubber outsole.',
                'images' => [
                    'Adiddas/Scarpe_Samba_OG_Bianco_B75806_01_00_standard.avif',
                    'Adiddas/Scarpe_Samba_OG_Bianco_B75806_02_standard_hover.avif',
                ],
                'featured' => true,
            ],
            [
                'brand' => 'Adidas', 'name' => 'Stan Smith Sneakers', 'slug' => 'adidas-stan-smith-sneakers',
                'sku' => 'ADI-M20325', 'category' => 'men-sneakers', 'gender' => 'unisex', 'price' => 34900, 'sizes' => 'shoe',
                'short' => 'Clean white leather tennis classic with a navy heel tab.',
                'description' => 'Minimal and timeless: a smooth white leather upper with perforated 3-Stripes, a navy heel tab and a low-profile rubber cupsole.',
                'images' => ['Adiddas/Scarpe_Stan_Smith_Bianco_M20325_01_standard.avif'],
            ],
            [
                'brand' => 'Adidas', 'name' => 'Superstar II Sneakers', 'slug' => 'adidas-superstar-ii-sneakers',
                'sku' => 'ADI-IH8659', 'category' => 'men-sneakers', 'gender' => 'unisex', 'price' => 34900, 'sizes' => 'shoe',
                'short' => 'Shell-toe legend in white leather with black 3-Stripes.',
                'description' => 'The rubber shell toe that defined a generation. White leather upper, black serrated 3-Stripes, gold-style tongue branding and a herringbone rubber outsole.',
                'images' => ['Adiddas/Scarpe_Superstar_II_Bianco_IH8659_01_standard.avif'],
            ],
            [
                'brand' => 'Adidas', 'name' => 'Terrex Free Hiker SL GORE-TEX — Beige', 'slug' => 'adidas-terrex-free-hiker-sl-gtx-beige',
                'sku' => 'ADI-KJ4431', 'category' => 'men-footwear', 'gender' => 'men', 'price' => 69900, 'sizes' => 'shoe',
                'short' => 'Waterproof GORE-TEX hiking shoe with speed-lace closure.',
                'description' => 'A lightweight hiker with a waterproof GORE-TEX membrane, quick-pull speed laces, a cushioned midsole and a grippy rubber outsole for trail and city alike. Beige with orange accents.',
                'images' => [
                    'Adiddas/Scarpe_da_hiking_TERREX_Freehiker_SL_GORE-TEX_Beige_KJ4431_01_00_standard.avif',
                    'Adiddas/Scarpe_da_hiking_TERREX_Freehiker_SL_GORE-TEX_Beige_KJ4431_19_hover_standard.avif',
                ],
                'new' => true,
            ],
            [
                'brand' => 'Adidas', 'name' => 'Terrex Free Hiker SL GORE-TEX — White', 'slug' => 'adidas-terrex-free-hiker-sl-gtx-white',
                'sku' => 'ADI-KI5163', 'category' => 'men-footwear', 'gender' => 'men', 'price' => 69900, 'sizes' => 'shoe',
                'short' => 'Waterproof GORE-TEX hiking shoe in white and black.',
                'description' => 'A lightweight hiker with a waterproof GORE-TEX membrane, quick-pull speed laces, a cushioned midsole and a grippy rubber outsole. White with black 3-Stripes.',
                'images' => ['Adiddas/Scarpe_da_hiking_TERREX_Freehiker_SL_GORE-TEX_Bianco_KI5163_01_00_standard.avif'],
                'new' => true,
            ],
            [
                'brand' => 'Adidas', 'name' => 'Oversized Contrast-Stitch T-Shirt', 'slug' => 'adidas-oversized-contrast-tshirt',
                'sku' => 'ADI-LI2490', 'category' => 'men-t-shirts-polos', 'gender' => 'men', 'price' => 14900, 'sizes' => 'apparel',
                'short' => 'Boxy off-white cotton tee with contrast stitching.',
                'description' => 'A dropped-shoulder, oversized T-shirt in off-white cotton jersey, with contrast top-stitching and a small embroidered Trefoil on the chest.',
                'images' => ['Adiddas/T-SHIRT_OVERSIZE_A_CONTRASTO_Bianco_LI2490_01_laydown.avif'],
            ],
            [
                'brand' => 'Adidas', 'name' => 'Washed Backpack — Olive', 'slug' => 'adidas-washed-backpack-olive',
                'sku' => 'ADI-KR1484', 'category' => 'men-bags', 'gender' => 'men', 'price' => 19900,
                'short' => 'Garment-washed olive backpack with twin front pockets.',
                'description' => 'A washed-canvas backpack in olive green with a Trefoil patch, flap front pocket, two lower utility pockets and padded shoulder straps.',
                'images' => ['Adiddas/ZAINO_LAVATO_Verde_KR1484_01_00_standard.avif'],
            ],

            // ---------------------------------------------------------------- Armani
            [
                'brand' => 'Armani', 'name' => 'Monogram Jacquard Baseball Cap', 'slug' => 'armani-monogram-baseball-cap',
                'sku' => 'ARM-EM007022', 'category' => 'men-caps', 'gender' => 'men', 'price' => 39900,
                'short' => 'Beige monogram cap with leather-trimmed brim and eagle plate.',
                'description' => 'An Emporio Armani baseball cap in beige monogram jacquard, with a contrasting leather-trimmed brim and a small metal eagle plaque.',
                'images' => ['ARMANI/EM007022_AF27571_U1041_F_SS2027.avif'], 'new' => true,
            ],
            [
                'brand' => 'Armani', 'name' => 'Logo-Strap Shoulder Bag', 'slug' => 'armani-logo-strap-shoulder-bag',
                'sku' => 'ARM-EW000539', 'category' => 'women-bags', 'gender' => 'women', 'price' => 79900,
                'short' => 'Black shoulder bag with a wide jacquard logo strap.',
                'description' => 'A compact black shoulder bag with zip closure and a wide, removable jacquard strap woven with the Armani logo.',
                'images' => ['ARMANI/EW000539_AF12103_MC032_F_SS2026.avif'], 'new' => true,
            ],
            [
                'brand' => 'Armani', 'name' => 'Small Top-Handle Tote', 'slug' => 'armani-small-top-handle-tote',
                'sku' => 'ARM-Y3D176', 'category' => 'women-bags', 'gender' => 'women', 'price' => 99900,
                'short' => 'Structured black mini tote with gold-tone ring hardware.',
                'description' => 'A structured black tote in grained faux leather with rolled top handles on gold-tone rings, a detachable shoulder strap and an embossed logo.',
                'images' => ['ARMANI/Y3D176_YFO5B_85218_F_SS2026.avif'], 'featured' => true,
            ],
            [
                'brand' => 'Armani', 'name' => 'Leather Bifold Wallet with Coin Pocket', 'slug' => 'armani-bifold-wallet-coin-pocket',
                'sku' => 'ARM-Y4R167', 'category' => 'men-wallets', 'gender' => 'men', 'price' => 44900,
                'short' => 'Dark brown grained-leather bifold with snap coin pocket.',
                'description' => 'A classic bifold in dark brown grained leather with multiple card slots, a full-length note compartment and a snap-close coin pocket.',
                'images' => ['ARMANI/Y4R167_Y068E_U6030_F_FW2026.avif', 'ARMANI/Y4R167_Y068E_U6030_E_FW2026.avif'],
            ],
            [
                'brand' => 'Armani', 'name' => 'Leather Zip-Around Wallet', 'slug' => 'armani-zip-around-wallet',
                'sku' => 'ARM-Y4R169', 'category' => 'men-wallets', 'gender' => 'men', 'price' => 49900,
                'short' => 'Dark brown leather continental wallet with zip pull.',
                'description' => 'A long zip-around wallet in dark brown grained leather, with organised card slots, note compartments and a leather zip pull.',
                'images' => ['ARMANI/Y4R169_Y068E_U6030_F_FW2026.avif', 'ARMANI/Y4R169_Y068E_U6030_A_FW2026.avif'],
            ],
            [
                'brand' => 'Armani', 'name' => 'Armani Code Eau de Toilette 125ml', 'slug' => 'armani-code-edt-125ml',
                'sku' => 'ARM-LD423500', 'category' => 'men-fragrances', 'gender' => 'men', 'price' => 44900,
                'short' => 'Giorgio Armani Code for men, refillable 125ml EDT.',
                'description' => 'Giorgio Armani Code Eau de Toilette in its refillable 125ml black bottle — a modern, seductive signature for men.',
                'images' => ['ARMANI/LD423500_NLP_125ML_D_FW2025.avif'],
            ],
            [
                'brand' => 'Armani', 'name' => 'Acqua di Giò Profondo Parfum 100ml', 'slug' => 'armani-acqua-di-gio-profondo-parfum-100ml',
                'sku' => 'ARM-LE309800', 'category' => 'men-fragrances', 'gender' => 'men', 'price' => 52900,
                'short' => 'The deep-blue Parfum concentration of Acqua di Giò Profondo.',
                'description' => 'Giorgio Armani Acqua di Giò Profondo Parfum, 100ml refillable spray — an intense, aquatic-aromatic scent inspired by the depths of the sea.',
                'images' => ['ARMANI/LE309800_NLP_100ML_D_FW2025.avif'], 'featured' => true,
            ],
            [
                'brand' => 'Armani', 'name' => 'Acqua di Giò Parfum 100ml', 'slug' => 'armani-acqua-di-gio-parfum-100ml',
                'sku' => 'ARM-LE311500', 'category' => 'men-fragrances', 'gender' => 'men', 'price' => 52900,
                'short' => 'Acqua di Giò in its richest Parfum concentration.',
                'description' => 'Giorgio Armani Acqua di Giò Parfum, 100ml refillable spray — the iconic fresh, marine signature in a deeper Parfum concentration.',
                'images' => ['ARMANI/LE311500_NLP_100ML_D_FW2025.avif'],
            ],
            [
                'brand' => 'Armani', 'name' => 'I Will Eau de Parfum 100ml', 'slug' => 'armani-i-will-edp-100ml',
                'sku' => 'ARM-LF704500', 'category' => 'men-fragrances', 'gender' => 'men', 'price' => 54900,
                'short' => 'Giorgio Armani I Will, 100ml refillable Eau de Parfum.',
                'description' => 'Giorgio Armani I Will Eau de Parfum, 100ml refillable bottle with an amber-to-black gradient — warm and assertive.',
                'images' => ['ARMANI/LF704500_NLP_100ML_D_FW2026.avif', 'ARMANI/LF704500_NLP_100ML_D_FW2026 (1).avif'],
                'new' => true,
            ],

            // ---------------------------------------------------------------- Louis Vuitton
            [
                'brand' => 'Louis Vuitton', 'name' => 'Keepall Bandoulière 35', 'slug' => 'louis-vuitton-keepall-bandouliere-35',
                'sku' => 'LV-M46655', 'category' => 'men-bags', 'gender' => 'men', 'price' => 895000,
                'short' => 'Compact Keepall in Monogram Eclipse canvas with shoulder strap.',
                'description' => 'The 35cm Keepall Bandoulière in Monogram Eclipse coated canvas with black leather trim, rolled handles, name tag and an adjustable, removable shoulder strap.',
                'images' => ['LV_/louis-vuitton-keepall-bandouliere-35--M46655_PM2_Front view.avif'], 'featured' => true,
            ],
            [
                'brand' => 'Louis Vuitton', 'name' => 'Ventiquattrore Gate Briefcase', 'slug' => 'louis-vuitton-ventiquattrore-gate',
                'sku' => 'LV-M29806', 'category' => 'men-bags', 'gender' => 'men', 'price' => 1150000,
                'short' => 'Slim tan leather briefcase with top handles and strap.',
                'description' => 'A refined, slim briefcase in tan grained leather with twin top handles, silver-tone hardware and a detachable shoulder strap — sized for a laptop and documents.',
                'images' => ['LV_/louis-vuitton-ventiquattrore-gate--M29806_PM2_Front view.avif'],
            ],
            [
                'brand' => 'Louis Vuitton', 'name' => 'Discovery Backpack PM', 'slug' => 'louis-vuitton-discovery-backpack-pm',
                'sku' => 'LV-M46684', 'category' => 'men-bags', 'gender' => 'men', 'price' => 850000,
                'short' => 'Monogram canvas backpack with zipped front pocket.',
                'description' => 'The Discovery Backpack PM in classic Monogram coated canvas with black leather side panels, a zipped front pocket and padded adjustable straps.',
                'images' => ['LV_/louis-vuitton-zaino-discovery-pm--M46684_PM2_Front view.avif'],
            ],
            [
                'brand' => 'Louis Vuitton', 'name' => 'Imagination Eau de Parfum 100ml', 'slug' => 'louis-vuitton-imagination-100ml',
                'sku' => 'LV-LP0491', 'category' => 'men-fragrances', 'gender' => 'men', 'price' => 115000,
                'short' => 'Bright citrus and black-tea fragrance, 100ml.',
                'description' => 'Louis Vuitton Imagination, 100ml — a luminous fragrance of citrus and tea, presented with its signature white canister.',
                'images' => ['LV_/louis-vuitton-profumo-imagination--LP0491_PM1_Side view.avif'],
            ],
            [
                'brand' => 'Louis Vuitton', 'name' => "L'Immensité Eau de Parfum 100ml", 'slug' => 'louis-vuitton-limmensite-100ml',
                'sku' => 'LV-LP0474', 'category' => 'men-fragrances', 'gender' => 'men', 'price' => 115000,
                'short' => 'Fresh and amber fragrance for men, 100ml.',
                'description' => "Louis Vuitton L'Immensité, 100ml — a fresh, sparkling opening over a warm amber base, presented with its signature white canister.",
                'images' => ['LV_/louis-vuitton-profumo-l-immensite--LP0474_PM1_Side view.avif'], 'featured' => true,
            ],
            [
                'brand' => 'Louis Vuitton', 'name' => 'Météore Eau de Parfum 100ml', 'slug' => 'louis-vuitton-meteore-100ml',
                'sku' => 'LV-LP0471', 'category' => 'men-fragrances', 'gender' => 'men', 'price' => 115000,
                'short' => 'Citrus-aromatic fragrance for men, 100ml.',
                'description' => 'Louis Vuitton Météore, 100ml — a vibrant citrus-aromatic fragrance, presented with its signature white canister.',
                'images' => ['LV_/louis-vuitton-profumo-meteore--LP0471_PM1_Side view.avif'],
            ],
            [
                'brand' => 'Louis Vuitton', 'name' => "L'Immensité Travel Spray", 'slug' => 'louis-vuitton-limmensite-travel-spray',
                'sku' => 'LV-LP0505', 'category' => 'men-fragrances', 'gender' => 'men', 'price' => 99000,
                'short' => "Refillable travel spray with L'Immensité refills.",
                'description' => "A refillable travel spray in black lacquer with refills of Louis Vuitton L'Immensité — the signature scent made for the journey.",
                'images' => [
                    'LV_/louis-vuitton-spray-da-viaggio-l-immensite--LP0505_PM2_Front view.avif',
                    'LV_/louis-vuitton-spray-da-viaggio-l-immensite--LP0505_PM1_Detail view.avif',
                ],
            ],
            [
                'brand' => 'Louis Vuitton', 'name' => '100ml Travel Case', 'slug' => 'louis-vuitton-100ml-travel-case',
                'sku' => 'LV-LS0985', 'category' => 'men-fragrances', 'gender' => 'men', 'price' => 250000,
                'short' => 'Monogram Eclipse case for a 100ml fragrance bottle.',
                'description' => 'A cylindrical travel case in Monogram Eclipse canvas with a polished metal clasp, made to protect a 100ml Louis Vuitton fragrance bottle.',
                'images' => ['LV_/louis-vuitton-cofanetto-da-viaggio-100ml--LS0985_PM2_Front view.png'],
            ],
            [
                'brand' => 'Louis Vuitton', 'name' => 'Les Parfums Miniature Set', 'slug' => 'louis-vuitton-miniature-fragrance-set',
                'sku' => 'LV-LP0538', 'category' => 'women-fragrances', 'gender' => 'unisex', 'price' => 72000,
                'short' => 'Five Louis Vuitton fragrances in miniature, gift boxed.',
                'description' => 'A collection of five Louis Vuitton fragrances in miniature bottles, presented on a tray in the signature white canister — ideal for discovering the house or gifting.',
                'images' => ['LV_/louis-vuitton-set-di-fragranze-in-miniatura--LP0538_PM2_Front view.png'],
            ],
            [
                'brand' => 'Louis Vuitton', 'name' => 'LV Crayon Lip Pencil — 192', 'slug' => 'louis-vuitton-lv-crayon-lip-pencil-192',
                'sku' => 'LV-LLC004', 'category' => 'women-makeup', 'gender' => 'women', 'price' => 22000,
                'short' => 'Precise, creamy lip liner in shade 192.',
                'description' => 'LV Crayon lip pencil in shade 192 — a creamy, long-wearing liner for defining and filling lips, in the Louis Vuitton Beauty collection.',
                'images' => [
                    'LV_/louis-vuitton-lv-crayon---matita-per-labbra---192--LLC004_PM1_Cropped view.avif',
                    'LV_/louis-vuitton-lv-crayon---matita-per-labbra---192--LLC004_PM1_Ambiance view.avif',
                ],
                'new' => true,
            ],
            [
                'brand' => 'Louis Vuitton', 'name' => 'LV Rouge Satin Lipstick — 106', 'slug' => 'louis-vuitton-lv-rouge-satin-lipstick-106',
                'sku' => 'LV-LLA002', 'category' => 'women-makeup', 'gender' => 'women', 'price' => 52000,
                'short' => 'Satin-finish lipstick in shade 106, refillable case.',
                'description' => 'LV Rouge satin lipstick in shade 106, set in a black and gold refillable case with the Monogram flower cap.',
                'images' => ['LV_/louis-vuitton-lv-rouge---rossetto-satinato---106--LLA002_PM2_Front view.avif'],
                'new' => true, 'featured' => true,
            ],

            // ---------------------------------------------------------------- Michael Kors
            [
                'brand' => 'Michael Kors', 'name' => 'Chain-Detail Leather Shoulder Bag', 'slug' => 'michael-kors-chain-leather-shoulder-bag',
                'sku' => 'MK-30F6AYTL7E', 'category' => 'women-bags', 'gender' => 'women', 'price' => 129000,
                'short' => 'Chocolate leather shoulder bag with gold chain and MK plaque.',
                'description' => 'A slouchy shoulder bag in chocolate brown leather with a gold-tone MK logo plaque and a chunky chain detail on the shoulder strap.',
                'images' => ['Micheal Kors/30F6AYTL7E-251-0201_1-tif.webp'], 'new' => true,
            ],
            [
                'brand' => 'Michael Kors', 'name' => 'Logo-Embossed Leather Satchel — Optic White', 'slug' => 'michael-kors-embossed-satchel-white',
                'sku' => 'MK-30F6G9IS1B', 'category' => 'women-bags', 'gender' => 'women', 'price' => 119000,
                'short' => 'Structured white satchel with MK charm and crossbody strap.',
                'description' => 'A structured satchel in optic white leather with a subtle embossed logo, top handles, a gold-tone MK charm and a detachable crossbody strap. Zip-top, multi-compartment interior.',
                'images' => ['Micheal Kors/30F6G9IS1B-165-0106_1-tif.webp', 'Micheal Kors/30F6G9IS1B-165-0106_2-tif.webp'],
                'new' => true, 'featured' => true,
            ],
            [
                'brand' => 'Michael Kors', 'name' => 'Signature Logo Satchel — Brown', 'slug' => 'michael-kors-signature-logo-satchel-brown',
                'sku' => 'MK-30R5G9IS6B', 'category' => 'women-bags', 'gender' => 'women', 'price' => 109000,
                'short' => 'Brown signature-logo satchel with luggage leather trim.',
                'description' => 'A structured satchel in brown MK signature logo canvas with luggage-tan leather handles, side gussets, a gold-tone MK charm and a detachable strap.',
                'images' => ['Micheal Kors/30R5G9IS6B-252-1335_1-tif.webp'],
            ],
            [
                'brand' => 'Michael Kors', 'name' => 'Signature Logo Tote — Brown', 'slug' => 'michael-kors-signature-logo-tote-brown',
                'sku' => 'MK-30S6GTVT4B', 'category' => 'women-bags', 'gender' => 'women', 'price' => 99000,
                'short' => 'Roomy signature-logo tote with front zip pocket.',
                'description' => 'A spacious tote in brown MK signature logo canvas with luggage leather shoulder straps, a front zip pocket and a hanging logo tag.',
                'images' => ['Micheal Kors/30S6GTVT4B-252-1335_1-tif.avif'],
            ],
            [
                'brand' => 'Michael Kors', 'name' => 'Leather Dome Satchel — Black', 'slug' => 'michael-kors-leather-dome-satchel-black',
                'sku' => 'MK-30T6GX4S7L', 'category' => 'women-bags', 'gender' => 'women', 'price' => 115000,
                'short' => 'Black pebbled-leather dome satchel with MK charm.',
                'description' => 'A rounded dome satchel in black pebbled leather with rolled top handles, gold-tone hardware, a hanging MK charm and a chain shoulder strap.',
                'images' => ['Micheal Kors/30T6GX4S7L-001-0001_1-tif.avif'],
            ],
            [
                'brand' => 'Michael Kors', 'name' => 'Signature Logo Passport Wallet', 'slug' => 'michael-kors-signature-passport-wallet',
                'sku' => 'MK-32F5GJ6T1B', 'category' => 'women-accessories', 'gender' => 'women', 'price' => 39900,
                'short' => 'Vanilla logo passport holder with tan leather lining.',
                'description' => 'A passport wallet in vanilla MK signature logo canvas with a snap tab closure and a luggage-tan leather interior with card slots.',
                'images' => ['Micheal Kors/32F5GJ6T1B-149-1546_1-tif.avif', 'Micheal Kors/32F5GJ6T1B-149-1546_2-tif.avif'],
            ],
            [
                'brand' => 'Michael Kors', 'name' => 'Leather Crescent Shoulder Bag', 'slug' => 'michael-kors-leather-crescent-shoulder-bag',
                'sku' => 'MK-32F6GY5U1L', 'category' => 'women-bags', 'gender' => 'women', 'price' => 109000,
                'short' => 'Chocolate leather half-moon bag with MK charm.',
                'description' => 'A curved crescent shoulder bag in soft chocolate pebbled leather with a gold-tone MK logo charm and an adjustable shoulder strap.',
                'images' => ['Micheal Kors/32F6GY5U1L-251-0201_1-tif.webp', 'Micheal Kors/32F6GY5U1L-251-0201_7-tif.webp'],
                'new' => true,
            ],
            [
                'brand' => 'Michael Kors', 'name' => 'Logo Jacquard Crossbody Bag', 'slug' => 'michael-kors-logo-jacquard-crossbody',
                'sku' => 'MK-38F5GJ6C6B', 'category' => 'women-bags', 'gender' => 'women', 'price' => 89000,
                'short' => 'Vanilla logo crossbody with tan leather trim and logo strap.',
                'description' => 'A flap crossbody in vanilla MK signature logo with luggage leather trim and a wide jacquard KORS logo strap.',
                'images' => ['Micheal Kors/38F5GJ6C6B-099-0160_1-tif.avif'],
            ],
            [
                'brand' => 'Michael Kors', 'name' => 'Pebbled Leather Backpack — Black', 'slug' => 'michael-kors-pebbled-leather-backpack-black',
                'sku' => 'MK-38F6GI7B3L', 'category' => 'women-bags', 'gender' => 'women', 'price' => 119000,
                'short' => 'Black pebbled-leather backpack with gold zips.',
                'description' => 'A rounded backpack in black pebbled leather with a front zip pocket, gold-tone zips, a top grab handle and adjustable shoulder straps.',
                'images' => ['Micheal Kors/38F6GI7B3L-001-0001_1-tif.avif', 'Micheal Kors/38F6GI7B3L-001-0001_4-tif.avif'],
            ],
            [
                'brand' => 'Michael Kors', 'name' => 'Large Leather Hobo Bag — Olive', 'slug' => 'michael-kors-large-leather-hobo-olive',
                'sku' => 'MK-38F6GV9H3L', 'category' => 'women-bags', 'gender' => 'women', 'price' => 125000,
                'short' => 'Slouchy olive pebbled-leather hobo with MK charm.',
                'description' => 'A large, slouchy hobo in olive pebbled leather with a single shoulder strap, gold-tone hardware and a hanging MK logo charm.',
                'images' => ['Micheal Kors/38F6GV9H3L-282-0301_1-tif.avif'], 'new' => true,
            ],

            // ---------------------------------------------------------------- New Balance
            [
                'brand' => 'New Balance', 'name' => 'Fresh Foam X 1080 Running Shoes', 'slug' => 'new-balance-fresh-foam-x-1080',
                'sku' => 'NB-M1080E', 'category' => 'men-sneakers', 'gender' => 'men', 'price' => 54900, 'sizes' => 'shoe',
                'short' => 'Plush daily trainer with a Fresh Foam X midsole.',
                'description' => 'A premium neutral running shoe with a cushioned Fresh Foam X midsole, breathable engineered knit upper and a smooth heel-to-toe ride. Sea salt with blue accents.',
                'images' => ['New balance/m10808e0_nb_05_i.webp'],
            ],
            [
                'brand' => 'New Balance', 'name' => '370 Sneakers', 'slug' => 'new-balance-370-sneakers',
                'sku' => 'NB-U370AA', 'category' => 'men-sneakers', 'gender' => 'unisex', 'price' => 29900, 'sizes' => 'shoe',
                'short' => 'Light grey retro runner with a wedge sole.',
                'description' => 'A retro-inspired runner in light grey suede and mesh with a tonal N logo and an elongated wedge midsole.',
                'images' => ['New balance/u370aa_nb_02_i.webp'],
            ],
            [
                'brand' => 'New Balance', 'name' => '530 Sneakers', 'slug' => 'new-balance-530-sneakers',
                'sku' => 'NB-U530CSB', 'category' => 'men-sneakers', 'gender' => 'unisex', 'price' => 34900, 'sizes' => 'shoe',
                'short' => "White and silver 2000s running classic.",
                'description' => 'The 530 revives a 2000s running silhouette with a white mesh upper, metallic silver overlays and ABZORB cushioning.',
                'images' => ['New balance/u530csb_nb_02_i.webp', 'New balance/u530csb_nb_04_i.webp'],
                'featured' => true,
            ],

            // ---------------------------------------------------------------- Nike
            [
                'brand' => 'Nike', 'name' => "Air Force 1 '07", 'slug' => 'nike-air-force-1-07',
                'sku' => 'NIKE-AF107', 'category' => 'men-sneakers', 'gender' => 'unisex', 'price' => 32900, 'sizes' => 'shoe',
                'short' => 'Triple-white leather basketball icon.',
                'description' => "The b-ball original: crisp all-white leather, stitched overlays, a Nike Air cushioned sole and the unmistakable AF1 profile.",
                'images' => ['Nike/AIR+FORCE+1+_07.avif'], 'featured' => true,
            ],
            [
                'brand' => 'Nike', 'name' => 'Air Jordan 1 Low SE', 'slug' => 'nike-air-jordan-1-low-se',
                'sku' => 'NIKE-AJ1LOWSE', 'category' => 'men-sneakers', 'gender' => 'men', 'price' => 39900, 'sizes' => 'shoe',
                'short' => 'White and grey suede-and-leather AJ1 Low.',
                'description' => 'The Air Jordan 1 Low SE in white leather with soft grey suede overlays, embroidered Wings logo on the heel and Air cushioning underfoot.',
                'images' => ['Nike/AIR+JORDAN+1+LOW+SE.avif', 'Nike/AIR+JORDAN+1+LOW+SE (1).avif', 'Nike/AIR+JORDAN+1+LOW+SE (2).avif'],
                'featured' => true, 'new' => true,
            ],
            [
                'brand' => 'Nike', 'name' => 'Nike Hybrid RN', 'slug' => 'nike-hybrid-rn',
                'sku' => 'NIKE-HYBRIDRN', 'category' => 'men-sneakers', 'gender' => 'men', 'price' => 34900, 'sizes' => 'shoe',
                'short' => 'White trainer with a bold black overlay and pink pops.',
                'description' => 'A versatile everyday trainer with a white upper, graphic black overlay, hot-pink accents and a cushioned platform sole.',
                'images' => ['Nike/M+NIKE+HYBRID+RN.avif'], 'new' => true,
            ],
            [
                'brand' => 'Nike', 'name' => 'ACG Zegama Hike', 'slug' => 'nike-acg-zegama-hike',
                'sku' => 'NIKE-ACGZEGAMA', 'category' => 'men-footwear', 'gender' => 'men', 'price' => 54900, 'sizes' => 'shoe',
                'short' => 'Mid-height trail hiker with a Vibram outsole.',
                'description' => 'Built for all-conditions terrain: a mid-height dark upper with a gusseted collar, responsive foam and a grippy Vibram rubber outsole with purple accents.',
                'images' => ['Nike/NIKE+ACG+ZEGAMA+HIKE.avif'],
            ],

            // ---------------------------------------------------------------- Tommy Hilfiger
            [
                'brand' => 'Tommy Hilfiger', 'name' => 'Leather Wallet & Key Fob Gift Set', 'slug' => 'tommy-hilfiger-wallet-keyfob-gift-set',
                'sku' => 'TH-AM0AM07931', 'category' => 'men-wallets', 'gender' => 'men', 'price' => 24900,
                'short' => 'Black leather bifold wallet with matching key fob.',
                'description' => 'A gift set of a black leather bifold wallet and a matching leather key fob, both finished with the Tommy Hilfiger flag.',
                'images' => ['Tommy Hilfigger/AM0AM07931_BDS_alternate1.webp'],
            ],
            [
                'brand' => 'Tommy Hilfiger', 'name' => 'Zip Card Holder', 'slug' => 'tommy-hilfiger-zip-card-holder',
                'sku' => 'TH-AM0AM14250', 'category' => 'men-wallets', 'gender' => 'men', 'price' => 14900,
                'short' => 'Black saffiano-texture card holder with zip pocket.',
                'description' => 'A compact black card holder with saffiano-style texture, contrast stitching, a front card slot and an L-shaped zip compartment.',
                'images' => ['Tommy Hilfigger/AM0AM14250_BDS_main.webp'],
            ],
            [
                'brand' => 'Tommy Hilfiger', 'name' => 'Leather Court Sneakers — Gum Sole', 'slug' => 'tommy-hilfiger-court-sneakers-gum-sole',
                'sku' => 'TH-FM0FM05367', 'category' => 'men-sneakers', 'gender' => 'men', 'price' => 29900, 'sizes' => 'shoe',
                'short' => 'White leather cupsole sneaker with navy heel and gum sole.',
                'description' => 'A clean white leather court sneaker with a navy heel tab, tonal branding and a contrasting gum cupsole.',
                'images' => ['Tommy Hilfigger/FM0FM05367_02S_main.webp'],
            ],
            [
                'brand' => 'Tommy Hilfiger', 'name' => 'Leather Court Sneakers — Green Accent', 'slug' => 'tommy-hilfiger-court-sneakers-green',
                'sku' => 'TH-FM0FM05879', 'category' => 'men-sneakers', 'gender' => 'men', 'price' => 32900, 'sizes' => 'shoe',
                'short' => 'White leather court sneaker with a green side stripe.',
                'description' => 'A minimal white leather court sneaker with a stone heel panel, a green side stripe and a cushioned white cupsole.',
                'images' => ['Tommy Hilfigger/FM0FM05879_YBL_main.webp'],
            ],
            [
                'brand' => 'Tommy Hilfiger', 'name' => 'Retro Runner Sneakers', 'slug' => 'tommy-hilfiger-retro-runner-sneakers',
                'sku' => 'TH-FM0FM05906', 'category' => 'men-sneakers', 'gender' => 'men', 'price' => 34900, 'sizes' => 'shoe',
                'short' => 'Cream retro runner with tan and red accents.',
                'description' => 'A retro-style runner in cream leather and suede with tan overlays, a red heel accent and a lightweight sole.',
                'images' => ['Tommy Hilfigger/FM0FM05906_Z00_main.webp'], 'new' => true,
            ],
            [
                'brand' => 'Tommy Hilfiger', 'name' => 'Tonneau Multifunction Watch', 'slug' => 'tommy-hilfiger-tonneau-multifunction-watch',
                'sku' => 'TH-1710761', 'category' => 'men-watches', 'gender' => 'men', 'price' => 49900,
                'short' => 'Tonneau-case watch with black dial and leather strap.',
                'description' => 'A tonneau-shaped stainless steel case with a black Roman-numeral multifunction dial and a black croc-effect leather strap.',
                'images' => ['Tommy Hilfigger/MWM1710761_000_main.webp'],
            ],
            [
                'brand' => 'Tommy Hilfiger', 'name' => 'Two-Tone Chronograph Watch — Green Dial', 'slug' => 'tommy-hilfiger-two-tone-chronograph-green',
                'sku' => 'TH-1792279', 'category' => 'men-watches', 'gender' => 'men', 'price' => 59900,
                'short' => 'Gold and steel sports chronograph with green dial.',
                'description' => 'A sporty chronograph with a green sunray dial, gold-tone tachymeter bezel and a two-tone stainless steel bracelet.',
                'images' => ['Tommy Hilfigger/MWM1792279_000_main.webp'], 'featured' => true,
            ],

            // ---------------------------------------------------------------- U.S. Polo Assn.
            [
                'brand' => 'U.S. Polo Assn.', 'name' => 'Cotton Baseball Cap — Green', 'slug' => 'us-polo-assn-cotton-cap-green',
                'sku' => 'USPA-US43181007', 'category' => 'men-caps', 'gender' => 'men', 'price' => 6900,
                'short' => 'Green cotton twill cap with embroidered navy logo.',
                'description' => 'A classic six-panel baseball cap in green cotton twill with the embroidered navy double-horseman logo and an adjustable back strap.',
                'images' => ['US Polo/US43181007_01_149_4.webp'],
            ],

            // ---------------------------------------------------------------- Versace
            [
                'brand' => 'Versace', 'name' => 'La Medusa Small Canvas Tote', 'slug' => 'versace-la-medusa-small-canvas-tote',
                'sku' => 'VER-1005861', 'category' => 'women-bags', 'gender' => 'women', 'price' => 350000,
                'short' => 'Black canvas tote with embossed logo and gold Medusa.',
                'description' => 'A structured tote in black canvas with a tonal embossed VERSACE logo, leather handles and the gold-tone La Medusa emblem.',
                'images' => ['Versace/90_1005861-1A03095_1B00V_20_LaMedusaSmallCanvasTote-Bags-Versace-online-store_1_5.avif'],
            ],
            [
                'brand' => 'Versace', 'name' => 'Emblème Nappa Bowling Bag', 'slug' => 'versace-embleme-nappa-bowling-bag',
                'sku' => 'VER-1024318', 'category' => 'women-bags', 'gender' => 'women', 'price' => 650000,
                'short' => 'Black nappa bowling bag with burgundy buckled straps.',
                'description' => 'A compact bowling bag in soft black nappa leather with contrasting burgundy buckled handles and the gold Medusa emblem.',
                'images' => ['Versace/90_1024318-1A17696_2B0AJ_20_Emblme~Nappa~Bowling~Bag-Shoulder~~Crossbody-Versace-online-store_0_0.avif'],
                'new' => true,
            ],
            [
                'brand' => 'Versace', 'name' => 'Severine Large Leather Shoulder Bag', 'slug' => 'versace-severine-large-shoulder-bag',
                'sku' => 'VER-1025802', 'category' => 'women-bags', 'gender' => 'women', 'price' => 950000,
                'short' => 'Architectural black leather bag with envelope flap.',
                'description' => 'A large top-handle shoulder bag in black leather with a sculptural trapezoid shape, envelope flap and discreet Medusa detail.',
                'images' => ['Versace/90_1025802-1A18837_1B00G_20_Severine~Large~Leather~Shoulder~Bag-Top~Handle-Versace-online-store_0_0.avif'],
                'featured' => true,
            ],
            [
                'brand' => 'Versace', 'name' => 'Emblème Nappa Hobo Bag', 'slug' => 'versace-embleme-nappa-hobo-bag',
                'sku' => 'VER-1026199', 'category' => 'women-bags', 'gender' => 'women', 'price' => 600000,
                'short' => 'Black nappa half-moon hobo with gold Medusa.',
                'description' => 'A half-moon hobo in black nappa leather with a slim shoulder strap and a statement gold-tone Medusa emblem.',
                'images' => ['Versace/90_1026199-1A17449_1B55J_20_Emblme~Nappa~Hobo~Bag-Shoulder~~Crossbody-Versace-online-store_0_0.avif'],
                'new' => true,
            ],
            [
                'brand' => 'Versace', 'name' => 'La Medusa Leather Top-Handle Bag', 'slug' => 'versace-la-medusa-leather-top-handle',
                'sku' => 'VER-DBFI039', 'category' => 'women-bags', 'gender' => 'women', 'price' => 750000,
                'short' => 'Black leather top-handle with chunky gold chain.',
                'description' => 'The La Medusa top-handle bag in black leather with the iconic gold Medusa head, a chunky gold-tone chain strap and a buckled flap.',
                'images' => [
                    'Versace/90_DBFI039-DVIT2T_KVO41_20_LaMedusaLeatherTop~Handle-Bags-Versace-online-store_1_2.avif',
                    'Versace/90_DBFI039-DVIT2T_KVO41_28_LaMedusaLeatherTop~Handle-Bags-Versace-online-store_0_2.avif',
                ],
                'featured' => true,
            ],
            [
                'brand' => 'Versace', 'name' => 'Millenyium Automatic Skeleton Watch', 'slug' => 'versace-millenyium-automatic-skeleton',
                'sku' => 'VER-PVE5R001', 'category' => 'men-watches', 'gender' => 'men', 'price' => 450000,
                'short' => 'Steel automatic with an open skeleton dial.',
                'description' => 'An automatic watch in polished stainless steel with an openworked skeleton dial, Greca-engraved bezel, exhibition case back and a steel link bracelet.',
                'images' => [
                    'Versace/90_PVE5R001-P0026_PNUL_20_Millenyium~Automatic~Skeleton~Watch-Watches-Versace-online-store_0_0.avif',
                    'Versace/90_PVE5R001-P0026_PNUL_22_Millenyium~Automatic~Skeleton~Watch-Watches-Versace-online-store_0_0.avif',
                ],
                'featured' => true,
            ],
            [
                'brand' => 'Versace', 'name' => 'Tolomeo Chrono Watch', 'slug' => 'versace-tolomeo-chrono-watch',
                'sku' => 'VER-PVE7Y003', 'category' => 'men-watches', 'gender' => 'men', 'price' => 220000,
                'short' => 'Two-tone chronograph with a green dial.',
                'description' => 'A chronograph with an octagonal steel case, green dial with gold-tone indices and a two-tone gold and steel bracelet.',
                'images' => ['Versace/90_PVE7Y003-P0026_PNUL_20_TolomeoChronoWatch-Watches-Versace-online-store_0_1.avif'],
            ],
            [
                'brand' => 'Versace', 'name' => 'Greca Edge Gent Watch', 'slug' => 'versace-greca-edge-gent-watch',
                'sku' => 'VER-PVE9Y002', 'category' => 'men-watches', 'gender' => 'men', 'price' => 180000,
                'short' => 'Square steel watch with a deep blue dial.',
                'description' => 'A square-case gent\'s watch in stainless steel with a deep blue dial, small seconds, date window and an integrated steel bracelet.',
                'images' => ['Versace/90_PVE9Y002-P0026_PNUL_20_GrecaEdgeGentWatch-Watches-Versace-online-store_0_1.avif'],
            ],
            [
                'brand' => 'Versace', 'name' => 'Dylan Blue Pour Homme EDT 100ml', 'slug' => 'versace-dylan-blue-pour-homme-edt-100ml',
                'sku' => 'VER-R721010', 'category' => 'men-fragrances', 'gender' => 'men', 'price' => 32900,
                'short' => 'Versace Dylan Blue for men, 100ml Eau de Toilette.',
                'description' => 'Versace Dylan Blue Pour Homme Eau de Toilette, 100ml — a fresh, aromatic-woody fragrance in the signature deep blue bottle.',
                'images' => ['Versace/90_R721010-R100MLS_RNUL_22_DylanBluePourHommeEDT100ml--Versace-online-store_2_1.avif'],
            ],
            [
                'brand' => 'Versace', 'name' => 'Eros Eau de Parfum 100ml', 'slug' => 'versace-eros-edp-100ml',
                'sku' => 'VER-R740110', 'category' => 'men-fragrances', 'gender' => 'men', 'price' => 39900,
                'short' => 'Versace Eros for men, 100ml Eau de Parfum.',
                'description' => 'Versace Eros Eau de Parfum, 100ml — a bold, sensual fragrance in the iconic turquoise Greek-inspired bottle.',
                'images' => ['Versace/90_R740110-R100MLS_RNUL_22_ErosEDP100ml-Eros-Versace-online-store_1_5.avif'],
                'featured' => true,
            ],

            // ---------------------------------------------------------------- Xerjoff
            [
                'brand' => 'Xerjoff', 'name' => 'Naxos Eau de Parfum 100ml', 'slug' => 'xerjoff-naxos-edp-100ml',
                'sku' => 'XJ-NAXOS-100', 'category' => 'men-fragrances', 'gender' => 'unisex', 'price' => 89900,
                'short' => 'Honeyed tobacco and lavender, a Sicilian tribute. 100ml.',
                'description' => 'Xerjoff Naxos Eau de Parfum, 100ml — part of the 1861 collection, a warm blend of honey, tobacco and lavender in the signature gold-capped bottle, presented in a luxury case.',
                'images' => [
                    'XERJOFF/gallery-naxos-eau-de-parfum-100ml.webp',
                    'XERJOFF/gallery-xerjoff-naxos-still.webp',
                    'XERJOFF/xerjoff-naxos-box.webp',
                ],
                'featured' => true,
            ],
            [
                'brand' => 'Xerjoff', 'name' => 'Alexandria II Eau de Parfum 50ml', 'slug' => 'xerjoff-alexandria-ii-edp-50ml',
                'sku' => 'XJ-ALEXANDRIA2-50', 'category' => 'men-fragrances', 'gender' => 'unisex', 'price' => 99900,
                'short' => 'Rich oud, rose and amber. 50ml.',
                'description' => 'Xerjoff Alexandria II Eau de Parfum, 50ml — an opulent oriental of oud, rose and amber in a deep amber bottle, presented in its gift box.',
                'images' => [
                    'XERJOFF/gallery-xerjoff-alexandriaII-eau-de-parfum-50ml.webp',
                    'XERJOFF/gallery-xerjoff-alexandriaII-still.webp',
                    'XERJOFF/xerjoff-alexandriaII-open-box-50ml.webp',
                ],
            ],
            [
                'brand' => 'Xerjoff', 'name' => 'Torino21 Eau de Parfum 50ml', 'slug' => 'xerjoff-torino21-edp-50ml',
                'sku' => 'XJ-TORINO21-50', 'category' => 'men-fragrances', 'gender' => 'unisex', 'price' => 59900,
                'short' => 'Fresh mint, lemon and basil. 50ml.',
                'description' => 'Xerjoff Torino21 Eau de Parfum, 50ml — a bright, herbal-citrus fragrance in a cobalt blue bottle, presented in its gift box.',
                'images' => [
                    'XERJOFF/gallery-xerjoff-torino21-eau-de-parfum-50ml.webp',
                    'XERJOFF/xerjoff-torino21-open-box-50ml.webp',
                ],
                'new' => true,
            ],
        ];
    }
}
