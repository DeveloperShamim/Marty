<?php
// One-off upgrade for an install that still has the old copied catalogue: renames it to Desh Harvest in place.
// Keeps product ids, prices, stock and orders.   php artisan tinker deploy/rebrand/apply-desh-harvest.php
use Illuminate\Support\Facades\DB;

$d = json_decode(file_get_contents(base_path('deploy/rebrand/desh-harvest.json')), true);
$now = now();
DB::transaction(function () use ($d, $now) {
    foreach ($d['products'] as $id => $p) {
        DB::table('products')->where('id', $id)->update([
            'name' => $p['name'], 'slug' => $p['slug'], 'brand_id' => $p['brand_id'], 'brand' => $p['brand'],
            'sku' => $p['sku'], 'barcode' => $p['barcode'], 'short_description' => $p['short_description'],
            'description' => $p['description'], 'meta_title' => $p['meta_title'], 'meta_description' => $p['meta_description'],
            'updated_at' => $now,
        ]);
        DB::table('product_images')->where('product_id', $id)->where('is_primary', 0)->delete();
        DB::table('product_images')->where('product_id', $id)->where('is_primary', 1)->update(['path' => $p['img'], 'alt' => $p['alt'], 'updated_at' => $now]);
    }
    foreach ($d['brands'] as $id => $b) {
        DB::table('brands')->where('id', $id)->update($b + ['updated_at' => $now]);
    }
    foreach ($d['categories'] as $slug => $c) {
        DB::table('categories')->where('slug', $slug)->update($c + ['updated_at' => $now]);
    }
    $banners = DB::table('banners')->orderBy('position')->orderBy('id')->get();
    foreach ($d['banners'] as $i => $b) {
        $row = ['title' => $b['title'], 'image' => $b['image'], 'link_url' => $b['link'], 'placement' => $b['placement'], 'position' => $i, 'is_active' => 1, 'show_on' => $b['placement'] === 'hero_side' ? 'desktop' : 'both', 'updated_at' => $now];
        if (isset($banners[$i])) DB::table('banners')->where('id', $banners[$i]->id)->update($row);
        else DB::table('banners')->insert($row + ['created_at' => $now]);
    }
    foreach ($banners->slice(count($d['banners'])) as $extra) DB::table('banners')->where('id', $extra->id)->delete();

    $settings = [
        'site_name' => 'Desh Harvest',
        'tagline' => 'Pantry, from home',
        'logo' => 'uploads/demo-shop/logo.png',
        'favicon' => 'uploads/demo-shop/favicon.svg',
        'footer_text' => 'Desh Harvest is a demo grocery shop: honey, ghee, oil, dates, spices and pantry staples, delivered across Bangladesh.',
        'order_number_prefix' => 'DH',
        'theme_primary_color' => '#2F6B2F',
        'theme_dark_color' => '#1E3A1C',
        'theme_surface_color' => '#FBF7EE',
        'theme_font' => 'nunito',
        'theme_corners' => 'rounded',
        'shop_subtitle' => 'Honey, ghee, oil, dates, spices, nuts and more',
        'home_categories_subtitle' => 'Honey, oil, dates, spices and pantry staples',
        'home_featured_brands_subtitle' => 'The Desh Harvest product lines',
        'hero_fallback_badge' => 'Desh Harvest',
        'hero_fallback_title' => 'Good food from home',
        'hero_fallback_subtitle' => 'Honey, ghee, oil, dates and pantry staples, delivered to your door.',
        'default_meta_title' => 'Desh Harvest | Honey, Ghee, Oil, Dates & Pantry Staples (Demo Shop)',
        'default_meta_description' => 'Desh Harvest is a demo grocery shop: honey, gawa ghee, mustard oil, dates, spices, nuts and organic food with cash on delivery.',
        'default_meta_keywords' => 'Desh Harvest, demo shop, honey, gawa ghee, mustard oil, dates, organic food',
        'contact_phone' => '01775-075543',
        'whatsapp_number' => '8801775075543',
        'contact_email' => 'hello@deshharvest.example',
        'contact_address' => 'Dhaka, Bangladesh',
        'contact_intro' => 'Need help choosing honey, ghee, oil or dates, or tracking an order? Call or WhatsApp the Desh Harvest team.',
        'facebook_url' => '', 'instagram_url' => '', 'twitter_url' => '', 'messenger_url' => '',
        'footer_copyright' => 'Copyright © ' . date('Y') . ' Desh Harvest (demo shop)',
        'home_category_rows' => json_encode($d['home_rows']),
    ];
    foreach ($settings as $k => $v) {
        DB::table('settings')->updateOrInsert(['key' => $k], ['value' => $v, 'updated_at' => $now]);
    }
});
\App\Models\Setting::forgetCache();
\Illuminate\Support\Facades\Cache::flush();
echo "done\n";
