<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Feature;
use App\Models\Product;

use App\Models\ProductReview;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** How many featured categories get a product row on the homepage, and how many products each row holds. */
    public const HOME_CATEGORY_ROWS = 4;
    /** A category row slides through up to 8 products; it is topped up to 4 with already-shown ones if short. */
    public const HOME_ROW_SIZE = 8;
    public const HOME_ROW_MIN = 4;
    public const JUST_FOR_YOU = 15;

    public function index()
    {
        // Launch mode (Admin → Homepage → Launch mode) has its own small-catalogue homepage
        if (\App\Support\LaunchMode::isOn()) {
            return $this->launch();
        }

        // Combo packs only show in their own section (Exclusive Combo Deals)
        $withImages = fn ($q) => $q->published()->where('is_combo', false)->with('images', 'category', 'brand', 'variants', 'skus');

        // Each main category followed by its sub-categories; a main category's count includes its sub-categories.
        // Categories switched off under Admin → Categories → "Show in homepage categories" are left out.
        $categories = Category::nest(Category::where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->published()])
            ->orderBy('position')
            ->get())
            ->flatMap(fn (Category $cat) => collect([$cat])->concat($cat->children))
            ->filter(fn (Category $cat) => $cat->show_in_home_slider !== false)
            ->values();

        // Brands show as a logo row that links to each brand's page; featured brands lead it
        $featuredBrands = Brand::where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->published()])
            ->orderByDesc('is_featured')
            ->orderBy('position')
            ->orderBy('name')
            ->get()
            ->filter(fn (Brand $b) => $b->products_count > 0)
            ->values();

        $banners = fn (string $placement) => Banner::live()
            ->placement($placement)
            ->orderBy('position')
            ->orderBy('id');

        $bestSellersQuery = Product::query()->tap($withImages)->where('is_best_seller', true)->latest();
        if ((clone $bestSellersQuery)->count() === 0) {
            $bestSellersQuery = Product::query()->tap($withImages)->latest();
        }
        $bestSellers = $bestSellersQuery->take(12)->get();

        $newArrivalsQuery = Product::query()->tap($withImages)->where('is_new_arrival', true)->latest();
        if ((clone $newArrivalsQuery)->count() === 0) {
            $newArrivalsQuery = Product::query()->tap($withImages)->latest();
        }
        $newArrivals = $newArrivalsQuery->take(12)->get();

        $flashProducts = Product::query()->tap($withImages)
            ->where('is_flash_sale', true)
            ->orderBy('flash_sale_position')
            ->orderBy('id')
            ->get();

        // The spot under the categories: Flash deals only while a timed sale is running (Admin → Flash Sale,
        // "Ends at" in the future); otherwise "Top Selling Products", the products ticked Featured in Admin → Products.
        $flashActive = $flashProducts->isNotEmpty() && flash_sale_running();
        $ourPicks = $flashActive ? collect() : Product::query()->tap($withImages)
            ->where('is_featured', true)->latest()->take(8)->get();
        $topSection = $flashActive ? $flashProducts : $ourPicks;

        // The two tabs below don't repeat what the top section (or the tab before) already shows,
        // unless that would leave a tab with fewer than 4 products.
        $withoutRepeats = function ($list, $shownIds) {
            $fresh = $list->reject(fn ($p) => $shownIds->contains($p->id))->values();

            return $fresh->count() >= self::HOME_ROW_MIN ? $fresh : $list;
        };
        $topIds = $topSection->take(8)->pluck('id');
        $bestSellers = $withoutRepeats($bestSellers, $topIds);
        $newArrivals = $withoutRepeats($newArrivals, $topIds->merge($bestSellers->take(8)->pluck('id')));

        $homeReviews = ProductReview::approved()
            ->with('product')
            ->latest()
            ->take(6) // 3 + 3 on desktop, 2 + 2 + 2 on tablets
            ->get();

        // Featured categories get one sliding row each. A product already shown in Flash deals / Top Selling Products or
        // Best sellers is skipped, so the page doesn't repeat itself; a small catalogue tops a row
        // back up to 4 rather than leave it half empty.
        $shown = $topSection->take(8)->pluck('id')->merge($bestSellers->take(8)->pluck('id'));
        $featuredHomeCategories = Category::where('is_active', true)
            ->where('is_featured', true)
            ->orderBy('position')
            ->take(self::HOME_CATEGORY_ROWS)
            ->get()
            ->each(function (Category $cat) use (&$shown) {
                $products = Product::whereIn('category_id', $cat->familyIds())->published()->with('images', 'category', 'brand', 'variants', 'skus')
                    ->latest()->take(16)->get();
                $fresh = $products->reject(fn ($p) => $shown->contains($p->id));
                $row = ($fresh->count() >= self::HOME_ROW_MIN
                    ? $fresh->take(self::HOME_ROW_SIZE)
                    : $fresh->concat($products->filter(fn ($p) => $shown->contains($p->id)))->take(self::HOME_ROW_MIN))->values();
                $shown = $shown->merge($row->pluck('id'));
                $cat->setRelation('products', $row);
            })
            ->filter(fn (Category $cat) => $cat->products->isNotEmpty())
            ->values();

        // A store can name its own homepage rows instead (setting "home_category_rows": a JSON list of
        // {title, cats: [category slugs], only: [product slugs]}). Each row may pull from several categories,
        // in the order given, and may show products that appear elsewhere on the page.
        $customRows = json_decode((string) setting('home_category_rows', ''), true);
        if (is_array($customRows) && $customRows) {
            $featuredHomeCategories = collect($customRows)->map(function ($row) use ($withImages) {
                $cats = Category::where('is_active', true)->whereIn('slug', (array) ($row['cats'] ?? []))->get()
                    ->sortBy(fn ($c) => array_search($c->slug, (array) $row['cats']))->values();
                if ($cats->isEmpty()) {
                    return null;
                }
                $only = array_values(array_filter((array) ($row['only'] ?? [])));
                $products = Product::query()->tap($withImages)
                    ->whereIn('category_id', $cats->flatMap(fn ($c) => $c->familyIds())->all())
                    ->when($only, fn ($q) => $q->whereIn('slug', $only))
                    ->latest()->take(16)->get();
                if ($only) {
                    $products = $products->sortBy(fn ($p) => array_search($p->slug, $only))->values();
                }
                $head = clone $cats->first();
                $head->name = trim((string) ($row['title'] ?? '')) ?: $head->name;
                $head->setRelation('products', $products->take(self::HOME_ROW_SIZE + 2)->values());

                return $head;
            })->filter(fn ($c) => $c && $c->products->isNotEmpty())->values();
        }

        $justForYou = $this->justForYou($withImages, $shown->merge($newArrivals->take(8)->pluck('id')));

        return view('storefront.home', [
            'heroBanners'            => $banners('hero')->get(),
            'heroSideBanners'        => $banners('hero_side')->get(),
            'features'               => Feature::where('is_active', true)->orderBy('position')->get(),
            'categories'             => $categories,
            'featuredHomeCategories' => $featuredHomeCategories,
            'coupons'                => Coupon::query()
                ->where('is_active', true)
                ->orderByDesc('created_at')
                ->get()
                ->filter(fn (Coupon $c) => $c->isCurrentlyActive())
                ->values()
                ->take(4),
            'flashProducts'          => $flashProducts,
            'flashActive'            => $flashActive,
            'ourPicks'               => $ourPicks,
            'bestSellers'            => $bestSellers,
            'newArrivals'            => $newArrivals,
            'featuredBrands'         => $featuredBrands,
            'homeReviews'            => $homeReviews,
            'justForYou'             => $justForYou,
            'comboDeals'             => Product::published()->combos()->with('images')->latest()->take(10)->get(),
        ]);
    }

    /** The launch mode homepage: one hero banner, the picked collection, material, comparison and trust sections. */
    private function launch()
    {
        $config = \App\Support\LaunchMode::config();

        return view('storefront.launch', [
            'launch'      => $config,
            'products'    => \App\Support\LaunchMode::products(),
            'homeReviews' => ($config['show_reviews'] ?? true)
                ? ProductReview::approved()->with('product')->latest()->take(6)->get()
                : collect(),
        ]);
    }

    /**
     * "Just for you" at the bottom of the homepage: in-stock products from the categories of what is in the
     * shopper's cart first, then anything not already on the page, in a fresh order each visit. A small
     * catalogue repeats products from higher up rather than leave the section short.
     */
    private function justForYou(\Closure $withImages, \Illuminate\Support\Collection $onPage): \Illuminate\Support\Collection
    {
        $cartIds = app(\App\Services\CartService::class)->productIds();
        $categoryIds = $cartIds->isEmpty() ? collect() : Product::whereIn('id', $cartIds)->pluck('category_id')->filter()->unique();
        $base = fn () => Product::query()->tap($withImages)->where('stock_quantity', '>', 0)->whereNotIn('id', $cartIds)->inRandomOrder();
        // How many to show: JUST_FOR_YOU unless the store sets its own (setting home_just_for_you_count, 4–60)
        $size = (int) setting('home_just_for_you_count', 0);
        $size = $size >= 4 ? min($size, 60) : self::JUST_FOR_YOU;

        $picks = $categoryIds->isEmpty() ? collect()
            : $base()->whereNotIn('id', $onPage)->whereIn('category_id', $categoryIds)->take($size)->get();
        foreach ([$onPage, collect()] as $skip) {
            if ($picks->count() >= $size) {
                break;
            }
            $picks = $picks->concat($base()->whereNotIn('id', $skip->merge($picks->pluck('id')))
                ->take($size - $picks->count())->get());
        }

        return $picks->values();
    }

    public function loadMore(Request $request)
    {
        // "Load more" under Just For You: the next products not on the page yet, in stock, in random order
        if ($request->input('section') === 'just_for_you') {
            $limit = max(1, min(20, (int) $request->input('limit', 10)));
            $exclude = collect(explode(',', (string) $request->input('exclude')))->map(fn ($id) => (int) $id)->filter()->take(500);
            $base = Product::published()->where('is_combo', false)->where('stock_quantity', '>', 0);
            $products = (clone $base)->with('images', 'category', 'brand', 'variants', 'skus')
                ->whereNotIn('id', $exclude)->inRandomOrder()->take($limit)->get();
            $html = $products->map(fn ($p) => '<div class="grid min-w-0">' . view('storefront.partials.product-card', ['product' => $p])->render() . '</div>')->implode('');
            $left = (clone $base)->whereNotIn('id', $exclude->merge($products->pluck('id')))->count();

            return response()->json(['html' => $html, 'has_more' => $left > 0, 'ids' => $products->pluck('id')]);
        }

        $page = max(1, (int) $request->input('page', 2));
        $limit = max(1, (int) $request->input('limit', 8));
        $offset = ($page - 1) * $limit;

        $withImages = fn ($q) => $q->published()->where('is_combo', false)->with('images', 'category', 'variants', 'skus');

        $query = Product::query()->tap($withImages)->where('is_featured', true)->latest();
        if ((clone $query)->count() === 0) {
            $query = Product::query()->tap($withImages)->latest();
        }

        $total = (clone $query)->count();
        $products = $query->skip($offset)->take($limit)->get();

        $html = '';
        foreach ($products as $product) {
            $html .= view('storefront.partials.product-card', ['product' => $product])->render();
        }

        $currentLoaded = min($offset + $products->count(), $total);

        return response()->json([
            'html'         => $html,
            'has_more'     => $currentLoaded < $total,
            'loaded_count' => $currentLoaded,
            'total_count'  => $total,
        ]);
    }
}
