<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A named product list for a Meta catalog (Marketing → Facebook feeds), served at /facebook-feed/{slug}.xml.
 * Products come from the ones picked by hand (each may carry its own ad title)
 * plus every published product of the chosen categories, except the ones the admin unticked
 * (new products in those categories join by themselves).
 */
class ProductFeed extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active'     => 'boolean',
        'in_stock_only' => 'boolean',
        'category_ids'  => 'array',
        'excluded_product_ids' => 'array',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(ProductFeedItem::class)->orderBy('position')->orderBy('id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function url(): string
    {
        return route('feed.facebook.custom', $this->slug);
    }

    public static function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $base = $base !== '' ? $base : 'feed';
        $slug = $base;
        $n = 2;
        while (self::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }

    /** Products of an included category that the admin unticked. */
    public function excludedIds(): array
    {
        return array_values(array_filter(array_map('intval', (array) $this->excluded_product_ids)));
    }

    /** Whether a product shows as ticked in the editor: picked by hand, or in an included category and not unticked. */
    public function includes(Product $product, $items): bool
    {
        if (isset($items[$product->id])) {
            return true;
        }

        return in_array((int) $product->category_id, array_map('intval', (array) $this->category_ids), true)
            && ! in_array((int) $product->id, $this->excludedIds(), true);
    }

    /**
     * The feed's products in order (picked ones first, then category ones), each with the feedItem relation
     * set to its ProductFeedItem when it was picked by hand. Hidden products are left out.
     */
    public function products(): Collection
    {
        $with = ['images', 'skus', 'brand', 'category'];
        $items = $this->items()->get()->keyBy('product_id');

        $picked = Product::published()->with($with)->whereIn('id', $items->keys())->get()
            ->sortBy(fn ($p) => [$items[$p->id]->position, $items[$p->id]->id])->values();

        $categoryIds = array_filter(array_map('intval', (array) $this->category_ids));
        $fromCategories = $categoryIds
            ? Product::published()->with($with)->whereIn('category_id', $categoryIds)
                ->whereNotIn('id', $items->keys())->whereNotIn('id', $this->excludedIds())->orderBy('id')->get()
            : new Collection();

        $all = $picked->concat($fromCategories)->each(fn ($p) => $p->setRelation('feedItem', $items[$p->id] ?? null));
        if ($this->in_stock_only) {
            $all = $all->filter(fn ($p) => $p->isInStock())->values();
        }

        return new Collection($all->all());
    }
}
