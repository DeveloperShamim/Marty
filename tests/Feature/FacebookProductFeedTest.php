<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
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
}
