<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Session-backed shopping cart. The session only stores product id, quantity
 * and the chosen variant label — all prices/names/images are resolved from the
 * database at read time so totals are always server-authoritative.
 */
class CartService
{
    private const KEY = 'cart';

    private function raw(): array
    {
        return session(self::KEY, []);
    }

    private function persist(array $lines): void
    {
        session([self::KEY => $lines]);
    }

    private function lineKey(int $productId, ?string $variant, ?int $skuId = null): string
    {
        return $productId . '|' . ($variant ?? '') . '|' . ($skuId ?? '');
    }

    public function add(int $productId, int $qty = 1, ?string $variant = null, ?int $skuId = null): void
    {
        $qty   = max(1, $qty);
        $lines = $this->raw();
        $key   = $this->lineKey($productId, $variant, $skuId);

        if (isset($lines[$key])) {
            $lines[$key]['qty'] += $qty;
        } else {
            $lines[$key] = [
                'product_id' => $productId,
                'qty'        => $qty,
                'variant'    => $variant,
                'sku_id'     => $skuId,
            ];
        }

        $this->persist($lines);
    }

    public function update(string $key, int $qty): void
    {
        $lines = $this->raw();
        if (! isset($lines[$key])) {
            return;
        }
        if ($qty <= 0) {
            unset($lines[$key]);
        } else {
            $lines[$key]['qty'] = $qty;
        }
        $this->persist($lines);
    }

    public function remove(string $key): void
    {
        $lines = $this->raw();
        unset($lines[$key]);
        $this->persist($lines);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    /**
     * Resolve the cart into a collection of display-ready line items.
     * Silently drops lines whose product was deleted / unpublished.
     */
    public function items(): Collection
    {
        $lines = $this->raw();
        if (empty($lines)) {
            return collect();
        }

        $products = Product::with(['images', 'skus'])
            ->whereIn('id', collect($lines)->pluck('product_id'))
            ->get()
            ->keyBy('id');

        return collect($lines)->map(function ($line, $key) use ($products) {
            $product = $products->get($line['product_id']);
            if (! $product || ! $product->is_published) {
                return null;
            }

            $skuId = $line['sku_id'] ?? null;
            $sku = null;
            if ($skuId) {
                $sku = $product->skus->firstWhere('id', $skuId);
            } elseif (! empty($line['variant']) && $product->skus->isNotEmpty()) {
                // Find matching SKU by attribute text if sku_id not explicitly set
                $variantText = (string) $line['variant'];
                $sku = $product->skus->first(function ($s) use ($variantText) {
                    return $s->matchesVariantString($variantText);
                });
            }

            $price = $sku ? $sku->getCalculatedSalePrice() : max(0, (float) $product->price);
            $maxStock = $sku ? (int) $sku->stock_quantity : (int) $product->stock_quantity;

            return (object) [
                'key'            => $key,
                'product'        => $product,
                'product_id'     => $product->id,
                'sku_id'         => $sku?->id,
                'sku'            => $sku,
                'name'           => $product->name,
                'slug'           => $product->slug,
                'image'          => $product->imageUrl(),
                'variant'        => $line['variant'] ?: $sku?->attributeLabel(),
                'price'          => $price,
                'unit_price'     => $price,
                'qty'            => (int) $line['qty'],
                'max_stock'      => $maxStock,
                'line_total'     => $price * (int) $line['qty'],
                'is_out_of_stock'=> $maxStock < (int) $line['qty'],
            ];
        })->filter()->values();
    }

    public function count(): int
    {
        return (int) $this->items()->sum('qty');
    }

    public function qtyInCart(int $productId, ?string $variant = null, ?int $skuId = null): int
    {
        $key = $this->lineKey($productId, $variant, $skuId);
        $line = $this->raw()[$key] ?? null;

        return $line ? (int) $line['qty'] : 0;
    }

    public function subtotal(): float
    {
        return (float) $this->items()->sum('line_total');
    }

    /**
     * "You May Also Like" for the cart drawer: in-stock products from the same categories as
     * the cart, best sellers and featured first, then other best sellers to fill up.
     */
    public function recommendations(int $limit = 8): Collection
    {
        $inCart = $this->productIds();
        $categoryIds = $inCart->isEmpty() ? collect() : Product::whereIn('id', $inCart)->pluck('category_id')->filter()->unique();

        $query = fn () => Product::published()
            ->with(['images', 'skus', 'variants'])
            ->whereNotIn('id', $inCart)
            ->where('stock_quantity', '>', 0)
            ->orderByDesc('is_best_seller')->orderByDesc('is_featured')->latest('id');

        $picks = $categoryIds->isEmpty() ? collect() : $query()->whereIn('category_id', $categoryIds)->take($limit)->get();
        if ($picks->count() < $limit) {
            $picks = $picks->concat($query()->whereNotIn('id', $picks->pluck('id'))->take($limit - $picks->count())->get());
        }

        return $picks->values();
    }

    /**
     * Products in the cart without a variation, as product id => line key, so product cards can show
     * "in your cart" on their bag button and remove that line with one tap.
     *
     * @return array<int, string>
     */
    public function simpleLineKeys(): array
    {
        $keys = [];
        foreach (array_keys($this->raw()) as $key) {
            [$productId, $variant, $skuId] = array_pad(explode('|', (string) $key, 3), 3, '');
            if ($variant === '' && $skuId === '' && ctype_digit($productId)) {
                $keys[(int) $productId] = $key;
            }
        }

        return $keys;
    }

    /**
     * Quantity of each product in the cart that has no options, for the − 1 + stepper on product cards.
     *
     * @return array<int, array{key: string, qty: int}>
     */
    public function simpleLineQtys(): array
    {
        $out = [];
        foreach ($this->raw() as $key => $line) {
            [$productId, $variant, $skuId] = array_pad(explode('|', (string) $key, 3), 3, '');
            if ($variant === '' && $skuId === '' && ctype_digit($productId)) {
                $out[(int) $productId] = ['key' => (string) $key, 'qty' => (int) ($line['qty'] ?? 1)];
            }
        }

        return $out;
    }

    /** Ids of the products in the cart, each once. */
    public function productIds(): Collection
    {
        return collect($this->raw())->pluck('product_id')->unique()->values();
    }

    public function toArray(): array
    {
        return [
            'count'    => $this->count(),
            'subtotal' => $this->subtotal(),
            'inCart'   => (object) $this->simpleLineKeys(),
            'inCartQty' => (object) $this->simpleLineQtys(),
        ];
    }
}
