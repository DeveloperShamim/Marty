<?php

namespace App\Http\Controllers;

use App\Models\Product;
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
    public function facebook()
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
        $xml->writeElement('title', $store);
        $xml->writeElement('link', route('home'));
        $xml->writeElement('description', $store . ' product catalog');

        Product::published()
            ->with(['images', 'skus', 'brand', 'category'])
            ->orderBy('id')
            ->chunk(200, function ($products) use ($xml, $currency, $store) {
                foreach ($products as $product) {
                    $this->item($xml, $product, $currency, $store);
                }
            });

        $xml->endElement(); // channel
        $xml->endElement(); // rss
        $xml->endDocument();

        return response($xml->outputMemory(), 200, [
            'Content-Type'  => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=900',
        ]);
    }

    private function item(XMLWriter $xml, Product $product, string $currency, string $store): void
    {
        $regular = (float) $product->regular_price;
        $price = (float) $product->price;
        if ($price <= 0 && $regular <= 0) {
            return; // Meta rejects items without a price
        }

        $description = $this->plain($product->short_description) ?: $this->plain($product->description) ?: $product->name;
        $images = $product->images->map(fn ($i) => image_url($i->path, $product->slug))->unique()->values();

        $xml->startElement('item');
        $xml->writeElement('g:id', (string) $product->id);
        $xml->writeElement('g:title', Str::limit($product->name, 150, ''));
        $xml->writeElement('g:description', Str::limit($description, 5000, ''));
        $xml->writeElement('g:link', route('product.show', $product));
        $xml->writeElement('g:image_link', $images->first() ?? $product->imageUrl());
        foreach ($images->slice(1, 10) as $extra) {
            $xml->writeElement('g:additional_image_link', $extra);
        }
        $xml->writeElement('g:availability', $product->isInStock() ? 'in stock' : 'out of stock');
        $xml->writeElement('g:condition', 'new');
        if ($product->on_sale && $regular > 0) {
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
