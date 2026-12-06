<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductFeed;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Marketing → Facebook feeds: named product lists (an Eid offer, best sellers…), each with its own
 * catalog feed link for Meta Commerce Manager, so carousel and catalog ads can show just those products.
 */
class ProductFeedController extends Controller
{
    public function index()
    {
        return view('admin.product-feeds.index', [
            'feeds'      => ProductFeed::withCount('items')->latest('id')->get(),
            'allCount'   => Product::published()->count(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $feed = ProductFeed::create([
            'name' => $data['name'],
            'slug' => ProductFeed::uniqueSlug(Str::slug($data['name'])),
        ]);
        ActivityLogger::log('Facebook Feed Created', "Created the Facebook feed \"{$feed->name}\".");

        return redirect()->route('admin.product-feeds.edit', $feed)->with('status', 'Feed created. Pick its products, then save.');
    }

    public function edit(ProductFeed $productFeed)
    {
        return view('admin.product-feeds.edit', [
            'feed'       => $productFeed,
            'items'      => $productFeed->items()->get()->keyBy('product_id'),
            'products'   => Product::with(['images', 'category'])->orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'included'   => $productFeed->products()->count(),
        ]);
    }

    public function update(Request $request, ProductFeed $productFeed)
    {
        $data = $request->validate([
            'name'            => ['required', 'string', 'max:120'],
            'is_active'       => ['nullable', 'boolean'],
            'in_stock_only'   => ['nullable', 'boolean'],
            'category_ids'    => ['nullable', 'array'],
            'category_ids.*'  => ['integer', Rule::exists('categories', 'id')],
            'product_ids'     => ['nullable', 'array'],
            'product_ids.*'   => ['integer', Rule::exists('products', 'id')],
            'titles'          => ['nullable', 'array'],
            'titles.*'        => ['nullable', 'string', 'max:150'],
        ]);

        $productFeed->update([
            'name'          => $data['name'],
            'is_active'     => $request->boolean('is_active'),
            'in_stock_only' => $request->boolean('in_stock_only'),
            'category_ids'  => array_values(array_map('intval', $data['category_ids'] ?? [])),
        ]);

        // Ticked products are saved in list order (with their ad titles). Products of an included category that
        // are unticked are remembered as left out; new products in those categories still join by themselves.
        $ids = array_values(array_unique(array_map('intval', $data['product_ids'] ?? [])));
        $categoryIds = $productFeed->category_ids ?: [];
        $excluded = $categoryIds
            ? Product::whereIn('category_id', $categoryIds)->whereNotIn('id', $ids)->pluck('id')->map(fn ($id) => (int) $id)->values()->all()
            : [];
        $productFeed->update(['excluded_product_ids' => $excluded]);

        $productFeed->items()->whereNotIn('product_id', $ids)->delete();
        foreach ($ids as $position => $productId) {
            $productFeed->items()->updateOrCreate(['product_id' => $productId], [
                'custom_title' => trim((string) ($data['titles'][$productId] ?? '')) ?: null,
                'position'     => $position,
            ]);
        }
        ActivityLogger::log('Facebook Feed Updated', "Updated the Facebook feed \"{$productFeed->name}\" (" . count($ids) . ' picked products).');

        return redirect()->route('admin.product-feeds.edit', $productFeed)->with('status', 'Feed saved. Meta picks up the change at its next scheduled fetch.');
    }

    public function destroy(ProductFeed $productFeed)
    {
        $name = $productFeed->name;
        $productFeed->delete();
        ActivityLogger::log('Facebook Feed Deleted', "Deleted the Facebook feed \"{$name}\".");

        return redirect()->route('admin.product-feeds.index')->with('status', 'Feed deleted. Its link no longer works.');
    }
}
