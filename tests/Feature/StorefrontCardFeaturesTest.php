<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The card − 1 + stepper, Just For You "Load more" and the customer quotes section. */
class StorefrontCardFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::forgetCache();
        $this->category = Category::create(['name' => 'Honey', 'slug' => 'honey', 'is_active' => true, 'position' => 1]);
    }

    private function product(string $name, array $attrs = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $this->category->id, 'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name),
            'regular_price' => 1000, 'stock_quantity' => 5, 'is_published' => true,
        ], $attrs));
    }

    public function test_card_shows_the_stepper_instead_of_add_to_cart_once_the_product_is_in_the_cart(): void
    {
        $honey = $this->product('Honey 1kg', ['is_featured' => true]);

        $html = $this->get(route('home'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/data-card-stepper data-product-id="' . $honey->id . '"[^>]*\shidden/', $html);

        $this->postJson('/cart/add', ['product_id' => $honey->id, 'qty' => 1])->assertOk()
            ->assertJsonPath('cart.inCartQty.' . $honey->id . '.qty', 1);

        $html = $this->get(route('home'))->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/data-card-stepper data-product-id="' . $honey->id . '"[^>]*\shidden/', $html);
        $this->assertMatchesRegularExpression('/data-add-cart class="gb-btn gb-btn-outline"\s+hidden/', $html);
    }

    public function test_just_for_you_load_more_skips_products_already_on_the_page(): void
    {
        $products = collect(range(1, 6))->map(fn ($i) => $this->product("Item $i"));
        $shown = $products->take(4)->pluck('id')->implode(',');

        $res = $this->getJson(route('home.load-more', ['section' => 'just_for_you', 'limit' => 10, 'exclude' => $shown]))->assertOk();
        $this->assertEqualsCanonicalizing($products->slice(4)->pluck('id')->all(), $res->json('ids'));
        $this->assertFalse($res->json('has_more'));
    }

    public function test_customer_quotes_are_saved_in_admin_and_shown_on_the_home_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->put(route('admin.home-sections.testimonials'), ['testimonials' => [
            ['quote' => 'Fresh and well packed.', 'name' => 'Rina Akter', 'role' => 'Teacher', 'rating' => 5],
            ['quote' => '', 'name' => '', 'role' => '', 'rating' => 5],
        ]])->assertRedirect();

        $this->assertCount(1, \App\Support\HomeSections::testimonials());
        $this->get(route('home'))->assertOk()->assertSee('Fresh and well packed.')->assertSee('Rina Akter')->assertSee('RA');
    }

    public function test_a_new_section_goes_in_at_its_default_place_in_a_saved_order(): void
    {
        Setting::put('home_sections', json_encode([
            ['key' => 'categories', 'on' => true], ['key' => 'deals', 'on' => true], ['key' => 'brands', 'on' => true], ['key' => 'category_rows', 'on' => true],
            ['key' => 'just_for_you', 'on' => true], ['key' => 'coupons', 'on' => true],
        ]));
        Setting::forgetCache();

        $keys = array_column(\App\Support\HomeSections::all(), 'key');
        $this->assertSame(array_search('just_for_you', $keys) + 1, array_search('testimonials', $keys));
    }

    public function test_top_selling_products_shows_only_four(): void
    {
        foreach (range(1, 7) as $i) {
            $this->product("Picked $i", ['is_featured' => true]);
        }

        $res = $this->get(route('home'))->assertOk();
        $this->assertCount(4, $res->viewData('ourPicks'));
        $section = explode('data-our-picks', $res->getContent(), 2)[1];
        $section = explode('</section>', $section, 2)[0];
        $this->assertSame(4, substr_count($section, 'gb-card-wide'));
    }
}
