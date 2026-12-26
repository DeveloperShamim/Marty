<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Feature;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSku;
use App\Models\ProductVariant;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Desh Harvest demo storefront: a made-up grocery brand with its own name, logo, colours, menu, homepage layout,
 * categories, brands, products and banners.
 *
 *   php artisan db:seed --class=DemoShopSeeder
 *
 * Replaces the catalogue (categories, brands, products, hero banners); orders, customers and staff are not touched.
 * The catalogue is in database/data/demo-shop-products.json. Every picture (logo, product art, category tiles,
 * brand badges, banners) is our own artwork in public/uploads/demo-shop/; nothing is loaded from another site.
 */
class DemoShopSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('data/demo-shop-products.json')), true);

        $this->seedSettings($data);
        $categories = $this->seedCategories($data['categories']);
        $brands = $this->seedBrands($data['brands']);
        $this->seedProducts($data['products'], $categories, $brands);
        $this->seedBanners($data['banners']);
        $this->seedHeaderMenu($categories);
        Setting::forgetCache();
    }

    private function seedSettings(array $data): void
    {
        $settings = [
            'site_name'                  => 'Desh Harvest',
            'tagline'                    => 'Pantry, from home',
            'logo'                       => $data['logo'],
            'favicon'                    => 'uploads/demo-shop/favicon.svg',
            'footer_text'                => 'Desh Harvest is a demo grocery shop: honey, ghee, oil, dates, spices and pantry staples, delivered across Bangladesh.',
            'order_number_prefix'        => 'DH',
            'search_placeholder'         => 'Search in...',
            // Brand colours: leaf green, a deep green menu bar, and a cream page
            'theme_primary_color'        => '#2F6B2F',
            'theme_dark_color'           => '#1E3A1C',
            'theme_surface_color'        => '#FBF7EE',
            'header_menu_style'          => 'dark',
            'theme_font'                 => 'nunito',
            'theme_corners'              => 'rounded',
            // No scrolling ticker above the header
            'header_promo_text'          => '',
            'home_categories_title'      => 'Featured Categories',
            'home_picks_title'           => 'Top Selling Products',
            'home_featured_brands_title' => 'Our Brands',
            'show_featured_brands'       => '1',
            'home_view_more_label'       => 'View all items',
            'default_cta_text'           => 'Add To Cart',
            'shop_subtitle'              => 'Honey, ghee, oil, dates, spices, nuts and more',
            'home_categories_subtitle'   => 'Honey, oil, dates, spices and pantry staples',
            'home_featured_brands_subtitle' => 'The Desh Harvest product lines',
            'hero_fallback_badge'        => 'Desh Harvest',
            'hero_fallback_title'        => 'Good food from home',
            'hero_fallback_subtitle'     => 'Honey, ghee, oil, dates and pantry staples, delivered to your door.',
            'default_meta_title'         => 'Desh Harvest | Honey, Ghee, Oil, Dates & Pantry Staples (Demo Shop)',
            'default_meta_description'   => 'Desh Harvest is a demo grocery shop: honey, gawa ghee, mustard oil, dates, spices, nuts and organic food with cash on delivery.',
            'default_meta_keywords'      => 'Desh Harvest, demo shop, honey, gawa ghee, mustard oil, dates, organic food',
            // Contact: the shop owner's own hotline (as in DatabaseSeeder); the email uses the reserved .example domain
            'contact_phone'              => '01775-075543',
            'contact_email'              => 'hello@deshharvest.example',
            'contact_address'            => 'Dhaka, Bangladesh',
            'whatsapp_number'            => '8801775075543',
            'facebook_url'               => '',
            'instagram_url'              => '',
            'twitter_url'                => '',
            'messenger_url'              => '',
            'footer_copyright'           => 'Copyright © ' . date('Y') . ' Desh Harvest (demo shop)',
            'category_sort'              => 'position',
            'home_category_rows'         => json_encode(array_map(fn ($row) => [
                'title' => $row['title'],
                'cats'  => $row['cats'],
                'only'  => array_map(fn ($name) => Str::slug($name), $row['only'] ?? []),
            ], $data['home_rows'] ?? [])),
            'contact_title'              => 'Customer Support',
            'contact_intro'              => 'Need help choosing honey, ghee, oil or dates, or tracking an order? Call or WhatsApp the Desh Harvest team.',
            'pdp_quality_badge'          => '100% natural',
            'pdp_authentic_label'        => 'Quality checked',
            // Homepage: banner, categories, top selling, brands, then one row per category
            'home_sections'              => json_encode([
                ['key' => 'trust', 'on' => false],
                ['key' => 'categories', 'on' => true],
                ['key' => 'deals', 'on' => true],
                ['key' => 'brands', 'on' => true],
                ['key' => 'category_rows', 'on' => true],
                ['key' => 'curated', 'on' => false],
                ['key' => 'just_for_you', 'on' => true],  // with Load more
                ['key' => 'testimonials', 'on' => false],
                ['key' => 'reviews', 'on' => false],
                ['key' => 'coupons', 'on' => false],
            ]),
        ];

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Setting::forgetCache();
    }

    /** @return array<string, Category> */
    private function seedCategories(array $rows): array
    {
        // The old catalogue goes; products first so nothing is left pointing at a removed category
        ProductSku::query()->delete();
        ProductVariant::query()->delete();
        ProductImage::query()->delete();
        Product::query()->delete();
        Category::query()->delete();

        $out = [];
        $featured = collect(json_decode((string) Setting::where('key', 'home_category_rows')->value('value'), true) ?: [])
            ->pluck('cats')->flatten()->unique()->all();
        foreach ($rows as $i => $c) {
            $out[$c['slug']] = Category::create([
                'name'             => $c['name'],
                'slug'             => $c['slug'],
                'icon'             => null,
                'image'            => $c['image'],
                'description'      => $c['desc'],
                'position'         => $i,
                'is_active'        => true,
                // "Featured on home": one product row each on the homepage
                'is_featured'      => in_array($c['slug'], $featured, true),
                'meta_title'       => "{$c['name']} | Desh Harvest",
                'meta_description' => "Shop {$c['name']} at Desh Harvest. {$c['desc']} Cash on delivery all over Bangladesh.",
            ]);
        }

        return $out;
    }

    /** @return array<string, Brand> */
    private function seedBrands(array $rows): array
    {
        Brand::query()->delete();
        $out = [];
        foreach ($rows as $i => $b) {
            $out[$b['slug']] = Brand::create([
                'name'        => $b['name'],
                'slug'        => $b['slug'],
                'logo'        => $b['logo'],
                'description' => $b['desc'],
                'position'    => $i,
                'is_active'   => true,
                'is_featured' => true,
            ]);
        }

        return $out;
    }

    private function seedProducts(array $rows, array $categories, array $brands): void
    {
        $count = count($rows);
        foreach ($rows as $i => $p) {
            $slug = Str::slug($p['name']);
            $category = $categories[$p['cat']];
            $brand = $brands[$p['brand']];
            $old = $p['old'] ?? null;
            $label = $p['label'] ?? '';

            $product = Product::create([
                'category_id'       => $category->id,
                'brand_id'          => $brand->id,
                'brand'             => $brand->name,
                'name'              => $p['name'],
                'slug'              => $slug,
                'sku'               => 'DH-' . strtoupper(Str::substr(md5($slug), 0, 6)),
                'short_description' => "{$p['name']} from Desh Harvest, packed fresh and delivered to your door.",
                'description'       => "<p>{$p['name']}. {$category->description}</p><p>This is a demo product in the Desh Harvest sample shop. Pay cash on delivery anywhere in Bangladesh.</p>",
                'regular_price'     => $old ?: $p['price'],
                'sale_price'        => $old ? $p['price'] : null,
                'cost_price'        => round($p['price'] * 0.7, 2),
                'barcode'           => 'DH-' . strtoupper(Str::substr(md5($slug), 0, 8)),
                'stock_quantity'    => 60,
                'unit'              => 'Piece',
                'is_published'      => true,
                'is_featured'       => (bool) ($p['top'] ?? false),      // Top Selling Products
                'is_new_arrival'    => $label === 'New Arrival',
                'is_best_seller'    => $label === 'Best Selling' || ! empty($p['top']),
                'is_flash_sale'     => false,
                'rating'            => 4.8,
                'reviews_count'     => 0,
                'meta_title'        => "Buy {$p['name']} Online | Desh Harvest",
                'meta_description'  => "Order {$p['name']} from Desh Harvest with cash on delivery all over Bangladesh.",
            ]);
            // "Latest first" lists keep the JSON order: the first row is the newest
            $product->forceFill(['created_at' => now()->subMinutes($i + 1), 'updated_at' => now()])->saveQuietly();

            ProductImage::create([
                'product_id' => $product->id,
                'path'       => $p['img'],
                'alt'        => $p['name'],
                'is_primary' => true,
                'position'   => 0,
            ]);
        }
    }

    private function seedBanners(array $rows): void
    {
        Banner::query()->delete();
        foreach ($rows as $i => $b) {
            Banner::create([
                'title'     => $b['title'],
                'image'     => $b['image'],
                'link_url'  => $b['link'],
                'placement' => $b['placement'],
                'position'  => $i,
                'is_active' => true,
                // The side card stands beside the slider on desktop; phones show the slider alone
                'show_on'   => $b['placement'] === 'hero_side' ? 'desktop' : 'both',
            ]);
        }

        // The trust strip is off on this layout, but keep sensible wording if it is switched back on
        Feature::where('title', 'Genuine Leather')->update(['title' => '100% Natural', 'subtitle' => 'Pure, quality-checked food']);
    }

    /** Menu bar: Offer Zone, then the categories. */
    private function seedHeaderMenu(array $categories): void
    {
        $order = ['honey', 'oil-ghee', 'dates', 'spices', 'nuts-seeds', 'beverage', 'rice', 'flours-lentils', 'organic', 'functional-food'];
        $items = [['type' => 'link', 'label' => 'Offer Zone', 'url' => '/shop?on_sale=1']];
        foreach ($order as $slug) {
            if (isset($categories[$slug])) {
                $items[] = ['type' => 'category', 'ref' => $categories[$slug]->id] + ($slug === 'organic' ? ['label' => 'Certified'] : []);
            }
        }
        Setting::updateOrCreate(['key' => 'header_menu'], ['value' => json_encode($items)]);
    }
}
