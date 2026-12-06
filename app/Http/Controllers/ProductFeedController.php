<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductFeed;
use Illuminate\Support\Str;
use XMLWriter;

/**
 * Product feed for a Meta (Facebook / Instagram) catalog, in the RSS 2.0 + g: format Commerce Manager reads.
 * Add its URL in Commerce Manager → Catalog → Data sources → Data feed, on a daily schedule.
 * Each item's id is the product id, the same id the pixel and Conversions API send as content_ids,
 * so catalog (carousel / dynamic) ads can match what people viewed and bought.
 */
class ProductFeedController extends Controller
{
    /** Every published product: the default catalog feed. */
    public function facebook()
    {
        $products = Product::published()->with(['images', 'skus', 'brand', 'category'])->orderBy('id')->get();

        // Which Marketing feeds each product is in, as custom_label_0, so one catalog can hold every product
        // and a product set ("Custom label 0 contains Eid offer") picks out a feed's products for an ad.
        $labels = [];
        foreach (ProductFeed::where('is_active', true)->orderBy('id')->get() as $feed) {
            foreach ($feed->products() as $p) {
                $labels[$p->id][] = $feed->name;
            }
        }

        return $this->respond(site_name() . ' product catalog', $products, $labels);
    }

    /** A feed made in Marketing → Facebook feeds: the products picked there, for its own catalog or product set. */
    public function custom(ProductFeed $feed)
    {
        abort_unless($feed->is_active, 404);

        $products = $feed->products();

        return $this->respond($feed->name, $products, $products->mapWithKeys(fn ($p) => [$p->id => [$feed->name]])->all());
    }

    private function respond(string $title, iterable $products, array $labels = [])
    {
        $currency = strtoupper((string) setting('currency_code', 'BDT'));
        $store = site_name();

        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('rss');
        $xml->writeAttribute('version', '2.0');
        $xml->writeAttribute('xmlns:g', 'http://base.google.com/ns/1.0');
        $xml->startElement('channel');
        $xml->writeElement('title', $title);
        $xml->writeElement('link', route('home'));
        $xml->writeElement('description', $title);

        foreach ($products as $product) {
            $this->item($xml, $product, $currency, $store, $labels[$product->id] ?? []);
        }

        $xml->endElement(); // channel
        $xml->endElement(); // rss
        $xml->endDocument();

        return response($xml->outputMemory(), 200, [
            'Content-Type'  => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=900',
        ]);
    }

    private function item(XMLWriter $xml, Product $product, string $currency, string $store, array $labels = []): void
    {
        $regular = (float) $product->regular_price;
        $price = (float) $product->price;
        // A feed made in Marketing can give a product its own ad title. The price always stays the shop's
        // price: Meta checks it against the product page and rejects items whose price differs.
        $override = $product->relationLoaded('feedItem') ? $product->getRelation('feedItem') : null;
        $onSale = $regular > 0 && $price < $regular;
        if ($price <= 0 && $regular <= 0) {
            return; // Meta rejects items without a price
        }

        $description = $this->plain($product->short_description) ?: $this->plain($product->description) ?: $product->name;
        $images = $product->images->map(fn ($i) => image_url($i->path, $product->slug))->unique()->values();

        $xml->startElement('item');
        $xml->writeElement('g:id', (string) $product->id);
        $xml->writeElement('g:title', Str::limit(trim((string) $override?->custom_title) ?: $product->name, 150, ''));
        $xml->writeElement('g:description', Str::limit($description, 5000, ''));
        $xml->writeElement('g:link', route('product.show', $product));
        $xml->writeElement('g:image_link', $images->first() ?? $product->imageUrl());
        foreach ($images->slice(1, 10) as $extra) {
            $xml->writeElement('g:additional_image_link', $extra);
        }
        $xml->writeElement('g:availability', $product->isInStock() ? 'in stock' : 'out of stock');
        $xml->writeElement('g:condition', 'new');
        if ($onSale) {
            $xml->writeElement('g:price', $this->money($regular, $currency));
            $xml->writeElement('g:sale_price', $this->money($price, $currency));
        } else {
            $xml->writeElement('g:price', $this->money($price > 0 ? $price : $regular, $currency));
        }
        // products also has an old plain-text brand column, which hides the relation behind ->brand
        $brand = $product->relationLoaded('brand') ? $product->getRelation('brand')?->name : null;
        $xml->writeElement('g:brand', $brand ?: (trim((string) $product->getAttribute('brand')) ?: $store));
        if ($product->category) {
            $xml->writeElement('g:product_type', $product->category->name);
        }
        if ($product->sku) {
            $xml->writeElement('g:mpn', (string) $product->sku);
        }
        if ($labels) {
            $xml->writeElement('g:custom_label_0', Str::limit(implode(', ', $labels), 100, ''));
        }
        $xml->endElement();
    }

    private function money(float $amount, string $currency): string
    {
        return number_format($amount, 2, '.', '') . ' ' . $currency;
    }

    private function plain(?string $html): string
    {
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}
