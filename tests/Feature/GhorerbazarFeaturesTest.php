<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Combo deals, the card − 1 + stepper, Just For You "Load more" and the customer quotes section. */
class GhorerbazarFeaturesTest extends TestCase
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

    private function combo(): Product
    {
        $honey = $this->product('Honey 1kg');
        $ghee = $this->product('Ghee 1kg', ['regular_price' => 2000]);
        $combo = $this->product('Honey Ghee Pack', ['regular_price' => 3000, 'sale_price' => 2700, 'is_combo' => true]);
        $combo->comboItems()->create(['product_id' => $honey->id, 'quantity' => 1, 'position' => 0]);
        $combo->comboItems()->create(['product_id' => $ghee->id, 'quantity' => 2, 'position' => 1]);

        return $combo;
    }

    public function test_combo_page_lists_its_items_and_the_add_combo_button(): void
    {
        $combo = $this->combo();

        $this->get(route('product.show', $combo))->assertOk()
            ->assertSee('Items in This Combo')
            ->assertSeeInOrder(['Honey 1kg', 'Ghee 1kg'])
            ->assertSee('Add Combo To Cart');
        $this->assertSame(10.0, $combo->comboSavePercent());
    }

    public function test_combos_show_in_their_own_section_and_page_not_in_the_shop(): void
    {
        $combo = $this->combo();

        $this->get(route('home'))->assertOk()->assertSee('data-home-combos', false)->assertSee('Exclusive Combo Deals')->assertSee('Save 10%');
        $this->get(route('combos'))->assertOk()->assertSee('Honey Ghee Pack');
        $this->get(route('shop'))->assertOk()->assertDontSee('Honey Ghee Pack');
        $this->get(route('shop', ['q' => 'Ghee Pack']))->assertOk()->assertSee('Honey Ghee Pack');
        $this->assertTrue($combo->fresh()->is_combo);
    }

    public function test_combo_goes_in_the_cart_as_one_line_at_the_combo_price(): void
    {
        $combo = $this->combo();

        $this->postJson('/cart/add', ['product_id' => $combo->id, 'qty' => 1])->assertOk()
            ->assertJsonPath('cart.count', 1)->assertJsonPath('cart.subtotal', 2700);
    }

    public function test_admin_saves_the_products_inside_a_combo(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $honey = $this->product('Honey 1kg');
        $ghee = $this->product('Ghee 1kg');

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $this->category->id, 'name' => 'Breakfast Pack', 'regular_price' => 2000, 'sale_price' => 1800,
            'stock_quantity' => 10, 'is_published' => '1', 'combo_form' => '1', 'is_combo' => '1',
            'combo_items' => [['product_id' => $honey->id, 'quantity' => 2], ['product_id' => $ghee->id, 'quantity' => 1], ['product_id' => '', 'quantity' => 1]],
        ])->assertRedirect();

        $pack = Product::where('name', 'Breakfast Pack')->firstOrFail();
        $this->assertTrue($pack->is_combo);
        $this->assertSame([[$honey->id, 2], [$ghee->id, 1]], $pack->comboItems->map(fn ($i) => [$i->product_id, $i->quantity])->all());

        // Switching Combo pack off clears the list
        $this->actingAs($admin)->put(route('admin.products.update', $pack), [
            'category_id' => $this->category->id, 'name' => 'Breakfast Pack', 'regular_price' => 2000,
            'stock_quantity' => 10, 'is_published' => '1', 'combo_form' => '1',
        ])->assertRedirect();
        $this->assertFalse($pack->fresh()->is_combo);
        $this->assertSame(0, $pack->comboItems()->count());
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
        ]));
        Setting::forgetCache();

        $keys = array_column(\App\Support\HomeSections::all(), 'key');
        $this->assertSame(array_search('brands', $keys) + 1, array_search('combos', $keys));
    }
}
