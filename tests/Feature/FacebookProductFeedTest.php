<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductFeed;
use App\Models\ProductImage;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacebookProductFeedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::forgetCache();
    }

    private function feed(): \SimpleXMLElement
    {
        $res = $this->get('/facebook-feed.xml')->assertOk();
        $this->assertStringContainsString('application/xml', $res->headers->get('Content-Type'));

        return simplexml_load_string($res->getContent());
    }

    private function g(\SimpleXMLElement $item): \SimpleXMLElement
    {
        return $item->children('http://base.google.com/ns/1.0');
    }

    public function test_feed_lists_published_products_with_catalog_fields(): void
    {
        $category = Category::create(['name' => 'Honey', 'slug' => 'honey', 'is_active' => true, 'position' => 1]);
        $brand = Brand::create(['name' => 'Sundarban', 'slug' => 'sundarban', 'is_active' => true]);
        $onSale = Product::create(['category_id' => $category->id, 'brand_id' => $brand->id, 'name' => 'Mustard Honey & Comb', 'slug' => 'mustard-honey',
            'short_description' => '<p>Raw <b>honey</b></p>', 'regular_price' => 1000, 'sale_price' => 850, 'stock_quantity' => 5, 'is_published' => true, 'sku' => 'HN-1']);
        ProductImage::create(['product_id' => $onSale->id, 'path' => 'uploads/products/a.jpg', 'is_primary' => true, 'position' => 1]);
        ProductImage::create(['product_id' => $onSale->id, 'path' => 'uploads/products/b.jpg', 'is_primary' => false, 'position' => 2]);
        $soldOut = Product::create(['category_id' => $category->id, 'name' => 'Ghee', 'slug' => 'ghee',
            'regular_price' => 700, 'stock_quantity' => 0, 'is_published' => true]);
        Product::create(['category_id' => $category->id, 'name' => 'Draft', 'slug' => 'draft',
            'regular_price' => 500, 'stock_quantity' => 3, 'is_published' => false]);

        $items = $this->feed()->channel->item;
        $this->assertCount(2, $items);

        $first = $this->g($items[0]);
        $this->assertSame((string) $onSale->id, (string) $first->id);
        $this->assertSame('Mustard Honey & Comb', (string) $first->title);
        $this->assertSame('Raw honey', (string) $first->description);
        $this->assertSame(route('product.show', $onSale), (string) $first->link);
        $this->assertStringEndsWith('uploads/products/a.jpg', (string) $first->image_link);
        $this->assertStringEndsWith('uploads/products/b.jpg', (string) $first->additional_image_link);
        $this->assertSame('1000.00 BDT', (string) $first->price);
        $this->assertSame('850.00 BDT', (string) $first->sale_price);
        $this->assertSame('in stock', (string) $first->availability);
        $this->assertSame('new', (string) $first->condition);
        $this->assertSame('Sundarban', (string) $first->brand);
        $this->assertSame('Honey', (string) $first->product_type);

        $second = $this->g($items[1]);
        $this->assertSame((string) $soldOut->id, (string) $second->id);
        $this->assertSame('700.00 BDT', (string) $second->price);
        $this->assertSame('', (string) $second->sale_price);
        $this->assertSame('out of stock', (string) $second->availability);
        $this->assertSame(site_name(), (string) $second->brand);
        $this->assertSame('Ghee', (string) $second->description);
    }

    public function test_admin_integrations_shows_the_feed_link(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.integrations.index'))
            ->assertOk()
            ->assertSee(route('feed.facebook'), false)
            ->assertSee('Product catalog feed', false);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_makes_a_feed_of_picked_products_with_its_own_link(): void
    {
        $honey = Category::create(['name' => 'Honey', 'slug' => 'honey', 'is_active' => true, 'position' => 1]);
        $oil = Category::create(['name' => 'Oil', 'slug' => 'oil', 'is_active' => true, 'position' => 2]);
        $a = Product::create(['category_id' => $honey->id, 'name' => 'Sundarban Honey', 'slug' => 'sh', 'regular_price' => 900, 'stock_quantity' => 4, 'is_published' => true]);
        $b = Product::create(['category_id' => $honey->id, 'name' => 'Black Seed Honey', 'slug' => 'bsh', 'regular_price' => 1200, 'stock_quantity' => 0, 'is_published' => true]);
        $c = Product::create(['category_id' => $oil->id, 'name' => 'Mustard Oil', 'slug' => 'mo', 'regular_price' => 400, 'stock_quantity' => 9, 'is_published' => true]);
        $d = Product::create(['category_id' => $oil->id, 'name' => 'Coconut Oil', 'slug' => 'co', 'regular_price' => 500, 'stock_quantity' => 9, 'is_published' => true]);
        $hidden = Product::create(['category_id' => $honey->id, 'name' => 'Draft Honey', 'slug' => 'dh', 'regular_price' => 100, 'stock_quantity' => 9, 'is_published' => false]);

        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.product-feeds.store'), ['name' => 'Eid offer'])
            ->assertRedirect(route('admin.product-feeds.edit', 'eid-offer'));
        $feed = ProductFeed::firstWhere('slug', 'eid-offer');

        $this->actingAs($admin)->get(route('admin.product-feeds.edit', $feed))->assertOk()->assertSee('Mustard Oil');
        $this->actingAs($admin)->put(route('admin.product-feeds.update', $feed), [
            'name' => 'Eid offer', 'is_active' => '1', 'in_stock_only' => '0',
            'product_ids' => [$c->id, $a->id, $hidden->id],
            'titles' => [$c->id => 'Pure Mustard Oil 1L', $a->id => ''],
        ])->assertRedirect();

        $items = $this->get('/facebook-feed/eid-offer.xml')->assertOk();
        $xml = simplexml_load_string($items->getContent());
        $ids = collect(iterator_to_array($xml->channel->item, false))->map(fn ($i) => (string) $this->g($i)->id)->all();
        $this->assertSame([(string) $c->id, (string) $a->id], $ids); // picked order, hidden product left out
        $this->assertSame('Pure Mustard Oil 1L', (string) $this->g($xml->channel->item[0])->title);
        $this->assertSame('400.00 BDT', (string) $this->g($xml->channel->item[0])->price);
        $this->assertSame('Sundarban Honey', (string) $this->g($xml->channel->item[1])->title);
        $this->assertSame('Eid offer', (string) $this->g($xml->channel->item[1])->custom_label_0);

        // Whole category + in stock only: Black Seed Honey (sold out) stays out
        $this->actingAs($admin)->put(route('admin.product-feeds.update', $feed), [
            'name' => 'Eid offer', 'is_active' => '1', 'in_stock_only' => '1',
            'product_ids' => [$d->id, $a->id, $b->id], 'category_ids' => [$honey->id],
        ]);
        $xml = simplexml_load_string($this->get('/facebook-feed/eid-offer.xml')->getContent());
        $ids = collect(iterator_to_array($xml->channel->item, false))->map(fn ($i) => (string) $this->g($i)->id)->all();
        $this->assertSame([(string) $d->id, (string) $a->id], $ids);

        // The editor ticks the whole category; unticking one keeps it out, while a new product in it joins
        $this->actingAs($admin)->get(route('admin.product-feeds.edit', $feed))->assertOk()
            ->assertSee('data-category="' . $honey->id . '"', false)->assertSee('feedCategory(this)', false);
        $this->actingAs($admin)->put(route('admin.product-feeds.update', $feed), [
            'name' => 'Eid offer', 'is_active' => '1', 'in_stock_only' => '0',
            'product_ids' => [$d->id, $b->id], 'category_ids' => [$honey->id],
        ]);
        $this->assertContains($a->id, $feed->fresh()->excluded_product_ids);
        $new = Product::create(['category_id' => $honey->id, 'name' => 'Lychee Honey', 'slug' => 'lh', 'regular_price' => 700, 'stock_quantity' => 3, 'is_published' => true]);
        $xml = simplexml_load_string($this->get('/facebook-feed/eid-offer.xml')->getContent());
        $ids = collect(iterator_to_array($xml->channel->item, false))->map(fn ($i) => (string) $this->g($i)->id)->all();
        $this->assertSame([(string) $d->id, (string) $b->id, (string) $new->id], $ids);
        $this->assertTrue($feed->fresh()->includes($new, $feed->items()->get()->keyBy('product_id')));
        $this->assertFalse($feed->fresh()->includes($a, $feed->items()->get()->keyBy('product_id')));

        // The All products feed labels members, so a product set can filter on it
        $all = simplexml_load_string($this->get('/facebook-feed.xml')->getContent());
        $labels = collect(iterator_to_array($all->channel->item, false))->mapWithKeys(fn ($i) => [(string) $this->g($i)->id => (string) $this->g($i)->custom_label_0])->all();
        $this->assertSame('Eid offer', $labels[(string) $d->id]);
        $this->assertSame('Eid offer', $labels[(string) $new->id]);
        $this->assertSame('', $labels[(string) $c->id]);
        $this->assertSame('', $labels[(string) $a->id]);

        // Index lists it with its link; switching it off takes the link down
        $this->actingAs($admin)->get(route('admin.product-feeds.index'))->assertOk()->assertSee($feed->url(), false);
        $this->actingAs($admin)->put(route('admin.product-feeds.update', $feed), ['name' => 'Eid offer', 'is_active' => '0']);
        $this->get('/facebook-feed/eid-offer.xml')->assertNotFound();

        $this->actingAs($admin)->delete(route('admin.product-feeds.destroy', $feed))->assertRedirect(route('admin.product-feeds.index'));
        $this->assertDatabaseCount('product_feed_items', 0);
    }

    public function test_order_managers_cannot_open_facebook_feeds(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'order_manager']))
            ->get(route('admin.product-feeds.index'))
            ->assertRedirect();
    }
}
