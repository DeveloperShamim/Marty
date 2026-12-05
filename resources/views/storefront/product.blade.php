@extends('layouts.storefront')

@php
    $title = $product->name;
    $rawTitle = $product->meta_title ?: null;
    $metaDescription = $product->meta_description ?: $product->short_description;
    $metaKeywords = $product->meta_keywords;
    $ogImage = $product->imageUrl();
    $ogType = 'product';
    $bulletSpecs = collect($product->specificationBullets(6));
    if ($bulletSpecs->isEmpty()) {
        $bulletSpecs = collect(preg_split('/\r\n|\r|\n/', (string) ($product->short_description ?: '')))
            ->map(fn ($l) => trim($l, " \t-•"))
            ->filter()
            ->take(6)
            ->values();
    }
    $specRows = $product->specificationRows();
    $whatsapp = preg_replace('/\D+/', '', (string) setting('contact_phone', ''));
    $isOutOfStock = $product->isOutOfStock();
    $savings = $product->on_sale ? ($product->regular_price - $product->price) : 0;

    // Store-wide lines set in Admin → Store Settings → Delivery; an empty one is not shown
    $authenticLabel = trim((string) setting('pdp_authentic_label', ''));
    $qualityBadge = trim((string) setting('pdp_quality_badge', ''));
    $returnText = trim((string) setting('pdp_return_text', ''));
    $insideLabel = setting('shipping_inside_label', 'Inside Dhaka');
    $outsideLabel = setting('shipping_outside_label', 'Outside Dhaka');
    $insideTime = setting('shipping_inside_time', '1–2 days');
    $outsideTime = setting('shipping_outside_time', '2–3 days');
    $codEnabled = (string) setting('pay_cod_enabled', '1') === '1';
    $onlineMethods = collect(\App\Services\FreeDelivery::ONLINE_METHODS)
        ->filter(fn ($m) => (string) setting("pay_{$m}_enabled", '1') === '1' && setting("{$m}_number"))
        ->map(fn ($m) => ['bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket'][$m])
        ->values();
    $onlineMethodsText = $onlineMethods->join(', ', ' or ');
    $returnsPage = $returnText !== '' ? \App\Models\Page::published()->where('slug', 'returns')->first() : null;

    $brandObj = null;
    if (!empty($product->brand_id)) {
        $brandObj = \App\Models\Brand::find($product->brand_id);
    }
    if (!$brandObj && is_object($product->brand) && $product->brand instanceof \App\Models\Brand) {
        $brandObj = $product->brand;
    }
    if (!$brandObj && is_string($product->brand) && trim($product->brand) !== '') {
        $bName = trim($product->brand);
        // Look the brand up only; a page view must never create one. An unknown brand shows as plain text.
        $brandObj = \App\Models\Brand::where('name', 'LIKE', $bName)
            ->orWhere('slug', \Illuminate\Support\Str::slug($bName))
            ->first();
    }

    // Product data for Google: lets search results show the price, stock and star rating
    $productUrl = rtrim((string) config('app.url'), '/') . '/' . ltrim(request()->path(), '/');
    $activeSkus = $product->skus->where('is_active', true);
    $skuPrices = $activeSkus->map(fn ($s) => (float) $s->getCalculatedSalePrice())->filter(fn ($p) => $p > 0);
    $currency = strtoupper((string) setting('currency_code', 'BDT'));
    $availability = 'https://schema.org/' . ($isOutOfStock ? 'OutOfStock' : 'InStock');
    $offer = $skuPrices->unique()->count() > 1
        ? [
            '@type' => 'AggregateOffer',
            'lowPrice' => number_format($skuPrices->min(), 2, '.', ''),
            'highPrice' => number_format($skuPrices->max(), 2, '.', ''),
            'offerCount' => $skuPrices->count(),
        ]
        : ['@type' => 'Offer', 'price' => number_format((float) $product->price, 2, '.', '')];
    $offer += [
        'priceCurrency' => $currency,
        'availability' => $availability,
        'itemCondition' => 'https://schema.org/NewCondition',
        'url' => $productUrl,
    ];
    $galleryUrls = $product->images->map(fn ($i) => $i->url())->filter()->values()->all();
    $jsonLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'image' => $galleryUrls ?: array_filter([$product->imageUrl()]),
        'description' => \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) ($product->meta_description ?: $product->short_description ?: $product->description)))), 500) ?: null,
        'sku' => $product->sku ?: null,
        'category' => $product->category?->name,
        'brand' => ($brandName = $brandObj?->name ?: (is_string($product->brand) ? trim($product->brand) : ''))
            ? ['@type' => 'Brand', 'name' => $brandName] : null,
        'offers' => $offer,
        'aggregateRating' => $ratingCount > 0 ? [
            '@type' => 'AggregateRating',
            'ratingValue' => $ratingAvg,
            'reviewCount' => $ratingCount,
        ] : null,
    ]);
@endphp

@section('content')
<script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
<main class="max-w-7xl mx-auto px-3.5 sm:px-5 lg:px-6 py-4 sm:py-6 pb-28 lg:pb-8">
  <style>[data-selected-val-hint]:empty::after { content: 'Choose one'; color: #a8a29e; font-weight: 500; }</style>

  {{-- Clean Breadcrumb --}}
  <nav class="flex items-center gap-1.5 sm:gap-2 text-xs sm:text-sm text-stone-500 mb-3 sm:mb-6 min-w-0 whitespace-nowrap sm:flex-wrap">
    <a href="{{ route('home') }}" class="hover:text-brand-600 transition-colors">Home</a>
    <span class="text-stone-300">/</span>
    @if($product->is_combo)
      <a href="{{ route('combos') }}" class="hover:text-brand-600 transition-colors">Combo Deals</a>
      <span class="text-stone-300">/</span>
    @elseif($product->category)
      <a href="{{ route('shop.category', $product->category) }}" class="hover:text-brand-600 transition-colors">{{ $product->category->name }}</a>
      <span class="text-stone-300">/</span>
    @endif
    <span class="text-stone-800 font-semibold truncate min-w-0 sm:max-w-xs md:max-w-md">{{ $product->name }}</span>
  </nav>

  {{-- Main Product Card Container --}}
  {{-- On phones the card has no frame or padding, so the photo uses the full width between the page margins --}}
  <div class="sm:bg-white sm:rounded-3xl sm:shadow-[0_2px_24px_-4px_rgba(0,0,0,0.04)] sm:border sm:border-stone-100 p-0 sm:p-6 lg:p-8">
   <div class="flex flex-col lg:flex-row gap-6 md:gap-8 lg:gap-12 items-start">
    {{-- Left: Gallery (Horizontal Thumbnails on Mobile/Tablet, Vertical on Desktop). On desktop it stays in view while a longer info column scrolls. --}}
    <div class="flex flex-col-reverse lg:flex-row gap-3 sm:gap-4 lg:gap-2 items-start w-full lg:w-[53%] shrink-0 lg:sticky lg:top-28">
      @php
        // Product videos come first in the gallery and play muted on repeat; photos follow
        $galleryVideos = $product->videos;
        $slideCount = $galleryVideos->count() + $product->images->count();
      @endphp
      @if($slideCount > 0)
        {{-- p-1 leaves room for the ring around the selected thumbnail. Phones use the dots under the photo instead. --}}
        <div class="{{ $slideCount > 1 ? 'hidden sm:flex' : 'flex' }} lg:flex-col gap-2.5 sm:gap-3 overflow-x-auto lg:overflow-y-auto w-full lg:w-[5.5rem] shrink-0 p-1 max-h-[480px] no-scrollbar">
          @foreach($galleryVideos as $vid)
            <button type="button" data-video="{{ $vid->url() }}" aria-label="Play video" class="gallery-thumb-btn relative w-14 h-14 sm:w-16 sm:h-16 lg:w-20 lg:h-20 rounded-xl sm:rounded-2xl {{ $loop->first ? 'opacity-100 ring-2 ring-stone-900 ring-offset-1' : 'opacity-75' }} hover:opacity-100 shrink-0 overflow-hidden transition-all duration-300 focus:outline-none active:outline-none border-0 outline-none cursor-pointer p-0 block bg-stone-900">
              <video src="{{ $vid->url() }}#t=0.5" muted playsinline preload="metadata" class="w-full h-full object-cover pointer-events-none block"></video>
              <span class="absolute inset-0 flex items-center justify-center pointer-events-none"><span class="w-6 h-6 rounded-full bg-white/90 text-stone-900 flex items-center justify-center shadow"><svg class="w-3 h-3 ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg></span></span>
            </button>
          @endforeach
          @foreach($product->images as $img)
            <button type="button" data-thumb="{{ $img->url() }}" data-color="{{ strtolower(trim($img->color ?? '')) }}" data-variation-tag="{{ strtolower(trim($img->color ?? '')) }}" data-alt="{{ strtolower(trim($img->alt ?? '')) }}" class="gallery-thumb-btn relative w-14 h-14 sm:w-16 sm:h-16 lg:w-20 lg:h-20 rounded-xl sm:rounded-2xl {{ $loop->first && $galleryVideos->isEmpty() ? 'opacity-100 ring-2 ring-stone-900 ring-offset-1' : 'opacity-75' }} hover:opacity-100 shrink-0 overflow-hidden transition-all duration-300 focus:outline-none active:outline-none border-0 outline-none cursor-pointer p-0 block bg-transparent">
              <img src="{{ $img->url() }}" loading="lazy" decoding="async" class="w-full h-full object-cover pointer-events-none block" alt="{{ $img->alt }}">
            </button>
          @endforeach
        </div>
      @endif

      <div class="flex-1 relative rounded-2xl sm:rounded-3xl aspect-square w-full bg-stone-100/70 overflow-hidden shadow-[0_4px_24px_-4px_rgba(0,0,0,0.05)] flex items-center justify-center group">
        {{-- Minimal Modern Floating Badge --}}
        <div id="pdImageDiscountWrap" class="absolute top-3.5 left-3.5 z-10 pointer-events-none">
          @if($isOutOfStock)
            <span class="inline-flex items-center gap-1.5 bg-stone-950/85 backdrop-blur-md text-white font-bold text-[10px] sm:text-[11px] px-3 py-1.5 rounded-full tracking-wider uppercase shadow-sm">
              Out of Stock
            </span>
          @elseif($product->on_sale)
            <span id="pdImageDiscountBadge" class="inline-flex items-center gap-1 bg-stone-950/85 backdrop-blur-md text-white font-bold text-[10px] sm:text-[11px] px-3 py-1.5 rounded-full tracking-tight shadow-sm">
              {{ $product->discount_percent }}% OFF
            </span>
          @else
            <span id="pdImageDiscountBadge" class="hidden inline-flex items-center gap-1 bg-stone-950/85 backdrop-blur-md text-white font-bold text-[10px] sm:text-[11px] px-3 py-1.5 rounded-full tracking-tight shadow-sm">
              0% OFF
            </span>
          @endif
        </div>

        {{-- Mobile & Tablet Image Counter Pill --}}
        @if($slideCount > 1)
          <div id="galleryCounterPill" class="hidden sm:block absolute bottom-3.5 left-3.5 z-10 bg-stone-950/60 backdrop-blur-md text-white/95 px-2.5 py-1 rounded-full text-[10px] sm:text-[11px] font-semibold tracking-wider font-mono pointer-events-none shadow-sm">
            <span id="galleryCurrentIdx">1</span> / {{ $slideCount }}
          </div>
        @endif

        {{-- Phones: dots show there are more photos (swipe or tap a dot); they follow the active photo --}}
        @if($slideCount > 1)
          <div class="sm:hidden absolute bottom-3 inset-x-0 z-10 flex justify-center gap-1.5" data-gallery-dots>
            @for($i = 0; $i < $slideCount; $i++)
              <button type="button" data-dot="{{ $i }}" class="h-1.5 rounded-full transition-all duration-300 shadow-sm {{ $i === 0 ? 'w-5 bg-white' : 'w-1.5 bg-white/60' }}" aria-label="Slide {{ $i + 1 }}"></button>
            @endfor
          </div>
        @endif

        {{-- Arrows: desktop and tablet only (on hover); phones swipe or use the dots --}}
        @if($slideCount > 1)
          <button type="button" id="pdPrevImg" class="hidden sm:flex absolute left-3 top-1/2 -translate-y-1/2 z-10 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/85 hover:bg-white backdrop-blur-md shadow-md text-stone-800 items-center justify-center transition-all duration-200 hover:scale-105 active:scale-95 opacity-90 sm:opacity-0 sm:group-hover:opacity-100 focus:opacity-100 focus:outline-none cursor-pointer border-0" aria-label="Previous Image">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
          </button>
          <button type="button" id="pdNextImg" class="hidden sm:flex absolute right-3 top-1/2 -translate-y-1/2 z-10 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/85 hover:bg-white backdrop-blur-md shadow-md text-stone-800 items-center justify-center transition-all duration-200 hover:scale-105 active:scale-95 opacity-90 sm:opacity-0 sm:group-hover:opacity-100 focus:opacity-100 focus:outline-none cursor-pointer border-0" aria-label="Next Image">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
          </button>
        @endif

        {{-- Modern Frosted Zoom Hint (Desktop only) --}}
        <div class="hidden sm:flex absolute bottom-3.5 right-3.5 z-10 bg-white/85 backdrop-blur-md text-stone-700 px-3 py-1.5 rounded-full shadow-sm pointer-events-none items-center gap-1.5 text-xs font-medium opacity-0 group-hover:opacity-100 transition-all duration-200 border-0">
          <svg class="w-3.5 h-3.5 text-stone-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
          <span>Zoom</span>
        </div>

        <img id="galleryMain" data-gallery-main src="{{ $product->imageUrl() }}" loading="eager" fetchpriority="high" decoding="async" class="w-full h-full object-cover transition-transform duration-700 ease-out group-hover:scale-105 select-none {{ $isOutOfStock ? 'opacity-70 grayscale-[30%]' : '' }}" alt="{{ $product->name }}" />
        @if($galleryVideos->isNotEmpty())
          {{-- Shown over the photo while a video slide is active; muted + playsinline so phones autoplay it in place --}}
          <video id="galleryVideo" src="{{ $galleryVideos->first()->url() }}" poster="{{ $product->imageUrl() }}" autoplay muted loop playsinline preload="auto" disablepictureinpicture
                 class="absolute inset-0 w-full h-full object-cover bg-stone-100" aria-label="{{ $product->name }} video"></video>
        @endif
      </div>
    </div>

    {{-- Right: Modern Clean Product Info Panel --}}
    <div class="w-full lg:flex-1 min-w-0 space-y-4">
      <div>
        {{-- Clean Category & Stock Line --}}
        <div data-pdp-meta class="flex items-center justify-between gap-3 text-xs text-stone-500 font-medium pb-1.5">
          <div class="flex items-center gap-2 flex-wrap">
            @if($brandObj)
              <a href="{{ route('shop.brand', $brandObj) }}" class="font-bold text-stone-900 hover:text-brand-600 transition-colors uppercase tracking-wider text-xs">{{ $brandObj->name }}</a>
            @elseif($product->brand)
              <span class="font-bold text-stone-900 uppercase tracking-wider text-xs">{{ $product->brand }}</span>
            @endif

            @if($product->category)
              <span class="text-stone-300">·</span>
              <a href="{{ route('shop.category', $product->category) }}" class="hover:text-stone-800 transition-colors">{{ $product->category->name }}</a>
            @endif
          </div>

          <div id="pdStockLine">
            {{-- Same pill markup as the script in syncPdpVariantStockAndPrice() writes when a variation is picked --}}
            @if($isOutOfStock)
              <span class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-rose-700 bg-rose-50 px-2.5 py-0.5 rounded-full">
                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Out of Stock
              </span>
            @elseif($product->stock_quantity > 0 && $product->stock_quantity <= 5)
              <span class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-amber-700 bg-amber-50 px-2.5 py-0.5 rounded-full">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Only {{ $product->stock_quantity }} Left
              </span>
            @else
              <span class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> In Stock
              </span>
            @endif
          </div>
        </div>

        {{-- Product Title --}}
        <h1 id="pdTitle" class="text-xl sm:text-2xl lg:text-3xl font-bold text-stone-900 tracking-tight leading-snug">{{ $product->name }}</h1>

        {{-- Star rating: only once there is at least one approved review --}}
        @if($ratingCount > 0)
          <a href="#reviews" class="inline-flex items-center gap-1.5 mt-1.5 text-xs sm:text-sm text-stone-600 hover:text-stone-900 transition-colors" data-pdp-rating>
            <span class="text-amber-400 tracking-tight" aria-hidden="true">@for($s = 1; $s <= 5; $s++){{ $s <= round($ratingAvg) ? '★' : '☆' }}@endfor</span>
            <span class="font-bold text-stone-900">{{ number_format($ratingAvg, 1) }}</span>
            <span class="underline underline-offset-2">({{ $ratingCount }} {{ $ratingCount === 1 ? 'review' : 'reviews' }})</span>
          </a>
        @endif

        {{-- Authentic & SKU Row --}}
        <div data-pdp-meta class="flex items-center gap-2 sm:gap-2.5 mt-1.5 sm:mt-2 text-xs text-stone-500 flex-wrap">
          @if($authenticLabel !== '')
            <span class="inline-flex items-center gap-1 text-[13px] text-emerald-700 font-semibold" data-pdp-authentic>
              <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
              {{ $authenticLabel }}
            </span>
          @endif
          @if($product->sku)
            @if($authenticLabel !== '')<span class="text-stone-300">·</span>@endif
            <span class="text-stone-500">SKU: <span class="font-mono text-stone-700">{{ $product->sku }}</span></span>
          @endif
        </div>

        {{-- Pricing Row --}}
        @php
          $skusPayload = $product->skus->map(fn($s) => [
            'id'               => $s->id,
            'attributes'       => $s->getAttributesData(),
            'stock'            => (int) $s->stock_quantity,
            'price_adjustment' => (float) $s->price_adjustment,
            'regular_price'    => $s->getCalculatedRegularPrice(),
            'sale_price'       => $s->getCalculatedSalePrice(),
          ])->values();
        @endphp

        <div id="pdpPriceContainer" class="flex items-baseline gap-2.5 sm:gap-3 flex-wrap pt-2.5 sm:pt-3 pb-1" data-skus="{{ json_encode($skusPayload) }}">
          <span id="pdPrice" class="text-2xl sm:text-3xl lg:text-4xl font-black text-stone-900 tracking-tight" data-base-price="{{ (float) $product->price }}">{{ money($product->price) }}</span>
          <span id="pdRegularPrice" class="text-stone-400 line-through text-sm sm:text-base font-normal {{ $product->on_sale ? '' : 'hidden' }}" data-base-regular="{{ (float) ($product->regular_price ?? 0) }}">{{ money($product->regular_price) }}</span>
          @if($product->on_sale)
            <span id="pdDiscountBadge" class="inline-flex items-center text-[11px] sm:text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200/70 px-2.5 py-0.5 rounded-full">
              Save {{ $product->discount_percent }}%
            </span>
          @else
            <span id="pdDiscountBadge" class="hidden inline-flex items-center text-[11px] sm:text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200/70 px-2.5 py-0.5 rounded-full"></span>
          @endif
        </div>
      </div>

      <hr class="border-stone-100 my-3" />

      {{-- Dynamic Variants --}}
      @if(isset($variantGroups) && $variantGroups->isNotEmpty())
        @foreach($variantGroups as $groupType => $group)
          @php
            $groupLower = strtolower($groupType);
            $isSizeRelated = (str_contains($groupLower, 'size') || str_contains($groupLower, 'dimension') || str_contains($groupLower, 'fitting') || str_contains($groupLower, 'length') || str_contains($groupLower, 'waist') || str_contains($groupLower, 'chest')) && !str_contains($groupLower, 'color') && !str_contains($groupLower, 'colour');
          @endphp
          <div data-variant-group="{{ $groupType }}" class="mb-3.5">
            <div class="flex items-center justify-between mb-2">
              <div class="text-xs font-bold uppercase tracking-wider text-stone-500 flex items-center gap-1">
                <span>{{ $groupType }}:</span>
                <span class="text-stone-900 font-extrabold normal-case text-xs tracking-normal" data-selected-val-hint></span>
              </div>
              @if(setting('size_guide_enabled', '0') === '1' && $isSizeRelated)
                <button type="button" data-open-size-guide data-category-hint="{{ $product->category->name ?? $groupType }}" class="text-[11px] font-semibold text-stone-500 hover:text-stone-950 underline underline-offset-2 transition-colors cursor-pointer" title="Open Size Guide">
                  Size Guide
                </button>
              @endif
            </div>
            <div class="flex flex-wrap gap-2 sm:gap-2.5">
              @foreach($group->options as $optValue)
                @php $swatch = \App\Support\ColorSwatch::for($groupType, $optValue); @endphp
                <button type="button" class="variant-btn min-h-[38px] px-3.5 py-1.5 gap-2 rounded-lg text-xs sm:text-sm font-semibold transition-all border border-stone-200 bg-stone-50/60 hover:bg-stone-100 text-stone-800 hover:text-stone-950 hover:border-stone-400 active:scale-95 cursor-pointer shadow-2xs flex items-center justify-center select-none" data-type="{{ $groupType }}" data-value="{{ $optValue }}">@if($swatch)<span class="w-4 h-4 rounded-full ring-1 ring-black/15 shrink-0" style="background: {{ $swatch }}" aria-hidden="true"></span>@endif{{ $optValue }}</button>
              @endforeach
            </div>
          </div>
        @endforeach
      @endif

      @if($product->is_combo)
        {{-- Combo pack: what is inside, as on ghorerbazar.com's combo pages --}}
        @php $comboItems = $product->comboItems()->with('product')->get()->filter(fn ($i) => $i->product); @endphp
        @if($comboItems->isNotEmpty())
          <div class="gb-combo-items" data-combo-items>
            <h2>Items in This Combo <span>({{ $comboItems->count() }} {{ \Illuminate\Support\Str::plural('product', $comboItems->count()) }})</span></h2>
            <table>
              <thead><tr><th scope="col">SL</th><th scope="col">Name</th><th scope="col">Qty</th></tr></thead>
              <tbody>
                @foreach($comboItems as $item)
                  <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>
                      <a href="{{ route('product.show', $item->product) }}" class="gb-combo-item">
                        <img src="{{ $item->product->imageUrl() }}" alt="" loading="lazy" />
                        <span>{{ $item->product->name }}</span>
                      </a>
                    </td>
                    <td>{{ $item->quantity }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      @endif

      {{-- Validation Error Alert Box --}}
      <div id="pdpErrorAlert" class="hidden bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold p-3 rounded-xl flex items-center gap-2 my-1">
        <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span id="pdpErrorMessage">Please select a variation option before adding to cart.</span>
      </div>

      {{-- Unified Action Bar: Quantity + Add to Cart + Buy Now --}}
      <div class="space-y-2.5 pt-1">
        <div class="gb-buy-rows flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3">
          {{-- Quantity Stepper ("Quantity:" label shows on the Ghorer Bazar theme, where the stepper has its own row) --}}
          <span class="gb-qty-label hidden">Quantity:</span>
          <div data-qty data-stepper class="inline-flex items-center justify-between border border-stone-200 rounded-xl bg-stone-50/50 hover:bg-white overflow-hidden shrink-0 h-11 sm:h-12 shadow-2xs self-start sm:self-auto w-32 sm:w-auto">
            <button type="button" data-dec class="w-9 sm:w-10 h-full text-stone-600 hover:text-stone-950 font-extrabold text-base hover:bg-stone-100 transition-colors focus:outline-none cursor-pointer flex items-center justify-center select-none" aria-label="Decrease quantity">−</button>
            <input id="pdQty" value="1" min="1" max="3" class="w-8 text-center border-0 font-bold text-stone-900 focus:outline-none text-sm bg-transparent" readonly />
            <button type="button" data-inc class="w-9 sm:w-10 h-full text-stone-600 hover:text-stone-950 font-extrabold text-base hover:bg-stone-100 transition-colors cursor-pointer flex items-center justify-center select-none" aria-label="Increase quantity">+</button>
          </div>

          {{-- Balanced 50/50 CTA Buttons Grid --}}
          <div id="mainProductActions" class="flex items-center gap-2.5 sm:gap-3 flex-1">
            {{-- Add to Cart: outlined, so the solid Order Now beside it is the main action --}}
            <button type="button" id="pdAddToCart" data-product-id="{{ $product->id }}" data-title="{{ $product->name }}" class="flex-1 h-11 sm:h-12 bg-white hover:bg-brand-50 border-2 border-brand-600 disabled:border-stone-200 active:scale-[0.98] text-brand-700 font-extrabold rounded-xl transition-all flex items-center justify-center gap-2 text-xs sm:text-sm uppercase tracking-wider cursor-pointer select-none touch-manipulation disabled:bg-stone-200 disabled:text-stone-400 disabled:cursor-not-allowed disabled:pointer-events-none disabled:shadow-none" @disabled($isOutOfStock)>
              <svg class="w-4 h-4 shrink-0 relative z-10 pointer-events-auto" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
              <span id="pdAddToCartText" class="relative z-10 pointer-events-auto select-none">{{ $isOutOfStock ? 'Out of Stock' : ($product->is_combo ? 'Add Combo To Cart' : setting('default_cta_text', 'Add To Cart')) }}</span>
            </button>

            {{-- Buy Now (Solid Black with Eye-Catching Motion) --}}
            <button type="button" id="pdBuyNow" data-buy-now data-product-id="{{ $product->id }}" data-title="{{ $product->name }}" data-checkout-url="{{ route('checkout.show') }}" class="buy-now-cta-effect flex-1 h-11 sm:h-12 bg-stone-950 hover:bg-black text-white font-extrabold rounded-xl transition-all flex items-center justify-center gap-2 text-xs sm:text-sm uppercase tracking-wider cursor-pointer select-none touch-manipulation disabled:bg-stone-200 disabled:text-stone-400 disabled:cursor-not-allowed disabled:pointer-events-none disabled:shadow-none" @disabled($isOutOfStock)>
              <span id="pdBuyNowText" class="relative z-10 pointer-events-auto select-none">{{ $isOutOfStock ? 'Out of Stock' : 'Buy Now' }}</span>
            </button>
          </div>
        </div>

        {{-- As on ghorerbazar.com: Order On WhatsApp (green) and Call For Order (blue) side by side, then the brand --}}
        @php $pdpCall = trim((string) (setting('order_hotline') ?: setting('contact_phone', ''))); @endphp
        @if($whatsapp || $pdpCall !== '')
          <div class="grid {{ $whatsapp && $pdpCall !== '' ? 'grid-cols-2' : 'grid-cols-1' }} gap-2.5 sm:gap-3">
            @if($whatsapp)
              <a href="https://wa.me/{{ $whatsapp }}?text={{ urlencode('Hi, I want to order: '.$product->name.' - '.url()->current()) }}" target="_blank" rel="noopener" class="gb-pdp-wa" data-pdp-whatsapp>
                <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-1.147 4.19 4.18-1.096z"/></svg>
                <span>Order On WhatsApp</span>
              </a>
            @endif
            @if($pdpCall !== '')
              <a href="tel:{{ preg_replace('/[^0-9+]/', '', $pdpCall) }}" class="gb-pdp-call" data-pdp-call>
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>
                <span>Call For Order</span>
              </a>
            @endif
          </div>
        @endif
        @if(! empty($brandObj))
          <a href="{{ route('shop.brand', $brandObj) }}" class="gb-pdp-brand" data-pdp-brand>
            <span class="font-semibold text-stone-800">Brand:</span>
            @if($brandObj->logo)
              <img src="{{ $brandObj->logoUrl() }}" alt="{{ $brandObj->name }}" class="h-6 w-auto max-w-[110px] object-contain" />
            @else
              <span>{{ $brandObj->name }}</span>
            @endif
          </a>
        @endif
      </div>

      {{-- Delivery: charges, time and any free-delivery offer in one calm panel --}}
      @php
        $fdOffer = \App\Services\FreeDelivery::config();
        $onlineFree = ! $product->free_delivery && $fdOffer['online_enabled'] && \App\Services\FreeDelivery::onlinePaymentAvailable();
      @endphp
      {{-- Phones: folded to one tappable line so the first screen stays on photo, price and buying.
           Desktop: always open (the summary line is hidden there). --}}
      @php
        $deliverySummary = $product->free_delivery
            ? 'Free on this product'
            : 'from ' . money(min((float) setting('shipping_inside_dhaka', 60), (float) setting('shipping_outside_dhaka', 120))) . ' · ' . $insideTime;
      @endphp
      <details open class="mt-1 rounded-xl border border-stone-200 text-xs sm:text-sm group/fold" data-pdp-fold>
        <summary class="lg:hidden flex items-center gap-3 px-3.5 py-3 cursor-pointer list-none select-none [&::-webkit-details-marker]:hidden">
          <svg class="w-5 h-5 text-stone-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M1 3h15v13H1zM16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
          <span class="flex-1 min-w-0 truncate"><b class="font-semibold text-stone-900">Delivery</b> <span class="text-stone-600">· {{ $deliverySummary }}</span>@if($onlineFree)<span class="text-emerald-700"> · free with {{ $onlineMethodsText }}</span>@endif</span>
          <svg class="w-4 h-4 text-stone-400 shrink-0 transition-transform group-open/fold:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </summary>
      <div class="divide-y divide-stone-100 max-lg:border-t max-lg:border-stone-100">
        <div class="flex items-start gap-3 px-3.5 py-3">
          <svg class="max-lg:hidden w-5 h-5 text-stone-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M1 3h15v13H1zM16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
          <div class="min-w-0 flex-1">
            <p class="max-lg:hidden font-semibold text-stone-900">Delivery</p>
            @if($product->free_delivery)
              <p class="text-emerald-700 font-semibold mt-0.5">Free delivery on this product, anywhere in Bangladesh</p>
            @else
              <dl class="mt-1 grid grid-cols-[auto_1fr] gap-x-3 gap-y-0.5 text-stone-600">
                <dt>{{ $insideLabel }}</dt><dd><b class="text-stone-900">{{ money(setting('shipping_inside_dhaka', 60)) }}</b> · {{ $insideTime }}</dd>
                <dt>{{ $outsideLabel }}</dt><dd><b class="text-stone-900">{{ money(setting('shipping_outside_dhaka', 120)) }}</b> · {{ $outsideTime }}</dd>
              </dl>
            @endif
          </div>
        </div>
        @if($onlineFree)
          <div class="flex items-start gap-3 px-3.5 py-2.5 text-emerald-800">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12v9H4v-9M2 7h20v5H2zM12 22V7M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7zM12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/></svg>
            {{-- A product that already meets the minimum says so plainly, instead of quoting the minimum --}}
            @php $fdQualifies = $fdOffer['online_min'] > 0 && (float) $product->price >= (float) $fdOffer['online_min']; @endphp
            <span data-pdp-online-free>Free delivery{{ $fdQualifies ? ' on this product' : '' }} when you pay with {{ $onlineMethodsText }}{{ $fdOffer['online_min'] > 0 && ! $fdQualifies ? ' on orders of ' . money($fdOffer['online_min']) . ' or more' : '' }}{{ $fdOffer['online_zones'] === 'inside_dhaka' ? ' (inside Dhaka)' : ($fdOffer['online_zones'] === 'outside_dhaka' ? ' (outside Dhaka)' : '') }}</span>
          </div>
        @endif
      </div>
      </details>
      {{-- Close the fold on phones before the page paints; desktop keeps it open, also after the window is widened --}}
      <script>(function (fold, mq) {
        if (!mq.matches) fold.removeAttribute('open');
        mq.addEventListener('change', function (e) { if (e.matches) fold.setAttribute('open', ''); });
      })(document.currentScript.previousElementSibling, window.matchMedia('(min-width: 1024px)'));</script>

      {{-- Trust points: short, never cut off --}}
      @php
        $trustPoints = array_values(array_filter([
          $qualityBadge !== '' ? [$qualityBadge, 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'] : null,
          $codEnabled ? ['Cash on delivery', 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'] : null,
          $returnText !== '' ? [$returnText, 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'] : null,
          ['Fast delivery', 'M13 10V3L4 14h7v7l9-11h-7z'],
        ]));
      @endphp
      <ul data-pdp-trust class="grid grid-cols-2 sm:flex sm:flex-wrap gap-x-3 sm:gap-x-5 gap-y-2.5 pt-3 text-xs text-stone-700">
        @foreach($trustPoints as [$label, $path])
          <li class="flex items-center gap-2 min-w-0">
            <svg class="w-4 h-4 text-brand-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
            <span class="leading-tight">{{ $label }}</span>
          </li>
        @endforeach
      </ul>

    </div>
   </div>

    {{-- Highlights: full width under the photo and the info, so neither column is left with a blank area.
         Two or more points make a ticked list; a single line is shown as a plain sentence. --}}
    @if($bulletSpecs->count() > 1)
      <div class="mt-5 sm:mt-6 pt-4 sm:pt-5 border-t border-stone-100" data-pdp-highlights>
        <p class="text-xs font-bold uppercase tracking-wider text-stone-400 mb-2.5">Key Highlights</p>
        <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-2 text-[13px] sm:text-sm text-stone-700">
          @foreach($bulletSpecs as $bullet)
            <li class="flex items-start gap-2">
              <svg class="w-4 h-4 mt-px shrink-0 text-brand-600" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
              <span class="leading-snug">{{ $bullet }}</span>
            </li>
          @endforeach
        </ul>
      </div>
    @elseif($bulletSpecs->count() === 1)
      <p class="mt-5 sm:mt-6 pt-4 sm:pt-5 border-t border-stone-100 text-sm text-stone-600 leading-relaxed" data-pdp-summary>{{ $bulletSpecs->first() }}</p>
    @endif
  </div>

  {{-- Luxury Product Information & Specifications Section --}}
  <section id="productDetailsSection" class="bg-white rounded-2xl sm:rounded-3xl border border-stone-200/90 p-4 sm:p-7 lg:p-9 mt-6 sm:mt-8 shadow-xs space-y-5 sm:space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3.5 sm:gap-4 border-b border-stone-100 pb-4 sm:pb-5">
      <div>
        <h2 class="text-lg sm:text-xl font-bold text-stone-900 tracking-tight">Product details</h2>
        <p class="text-xs sm:text-sm text-stone-500 mt-0.5">Description, specifications and delivery</p>
      </div>

      {{-- Modern Pill Tabs (Mobile Responsive: Single-row horizontal scroll / flex-nowrap) --}}
      <div class="w-full sm:w-auto overflow-x-auto scrollbar-none -mx-1 px-1 py-0.5">
        <div class="inline-flex p-1 bg-stone-100/90 rounded-2xl border border-stone-200/70 text-xs font-bold gap-1 min-w-full sm:min-w-0" data-pdp-tabs>
          <button type="button" data-pdp-tab="description" class="pdp-tab-btn active flex-1 sm:flex-initial px-3 sm:px-4 py-2 rounded-xl bg-white text-stone-950 shadow-xs font-extrabold transition-all cursor-pointer flex items-center justify-center gap-1.5 whitespace-nowrap text-xs">
            <span>Overview</span>
          </button>
          @if(! empty($specRows))
            <button type="button" data-pdp-tab="specs" class="pdp-tab-btn flex-1 sm:flex-initial px-3 sm:px-4 py-2 rounded-xl text-stone-600 hover:text-stone-950 font-bold transition-all cursor-pointer flex items-center justify-center gap-1.5 whitespace-nowrap text-xs">
              <span>Specifications</span>
              <span class="ml-0.5 text-[10px] px-1.5 py-0.5 rounded-full bg-stone-200 text-stone-700">{{ count($specRows) }}</span>
            </button>
          @endif
          <button type="button" data-pdp-tab="delivery" class="pdp-tab-btn flex-1 sm:flex-initial px-3 sm:px-4 py-2 rounded-xl text-stone-600 hover:text-stone-950 font-bold transition-all cursor-pointer flex items-center justify-center gap-1.5 whitespace-nowrap text-xs">
            <span>Shipping &amp; Warranty</span>
          </button>
        </div>
      </div>
    </div>

    {{-- Tab 1: Description & Overview --}}
    <div id="pdpTabPaneDescription" class="pdp-tab-pane space-y-5">
      @if($product->description)
        @if(strip_tags($product->description) !== $product->description)
          <div class="product-rich-description prose prose-stone max-w-none text-stone-700 leading-relaxed text-sm md:text-base space-y-4">
            {!! \App\Support\SafeHtml::clean($product->description) !!}
          </div>
        @else
          <div class="text-stone-700 leading-relaxed max-w-4xl space-y-3.5 text-sm md:text-base">
            @foreach(preg_split('/\n\n+/', (string) $product->description) as $para)
              @if(trim($para))<p>{{ $para }}</p>@endif
            @endforeach
          </div>
        @endif
      @else
        <p class="text-stone-400 italic text-sm">No detailed description provided for this item yet.</p>
      @endif
    </div>

    {{-- Tab 2: Specifications --}}
    @if(! empty($specRows))
      <div id="pdpTabPaneSpecs" class="pdp-tab-pane hidden space-y-4">
        <div class="overflow-x-auto rounded-2xl border border-stone-200/90 shadow-2xs bg-white">
          <table class="w-full text-xs sm:text-sm text-left border-collapse">
            <tbody>
              <tr class="bg-stone-50/80 border-b border-stone-200/90">
                <th colspan="2" class="px-4 py-2.5 font-extrabold text-stone-800 uppercase tracking-wider text-[11px]">Key Information</th>
              </tr>
              @if($product->brand)
                <tr class="border-b border-stone-100 hover:bg-stone-50/40 transition-colors">
                  <td class="px-4 py-3 w-36 sm:w-52 font-semibold text-stone-500">Brand / Manufacturer</td>
                  <td class="px-4 py-3 font-bold text-stone-900">{{ $product->brand }}</td>
                </tr>
              @endif
              <tr class="border-b border-stone-100 hover:bg-stone-50/40 transition-colors">
                <td class="px-4 py-3 w-36 sm:w-52 font-semibold text-stone-500">Category</td>
                <td class="px-4 py-3 font-bold text-stone-900">{{ $product->category?->name ?: 'General' }}</td>
              </tr>
              @if($product->sku)
                <tr class="border-b border-stone-100 hover:bg-stone-50/40 transition-colors">
                  <td class="px-4 py-3 w-36 sm:w-52 font-semibold text-stone-500">Product SKU</td>
                  <td class="px-4 py-3 font-mono font-bold text-xs text-stone-800">{{ $product->sku }}</td>
                </tr>
              @endif
              @if($product->unit)
                <tr class="border-b border-stone-100 hover:bg-stone-50/40 transition-colors">
                  <td class="px-4 py-3 w-36 sm:w-52 font-semibold text-stone-500">Unit / Packing</td>
                  <td class="px-4 py-3 font-bold text-stone-900">{{ $product->unit }}</td>
                </tr>
              @endif

              <tr class="bg-stone-50/80 border-b border-stone-200/90">
                <th colspan="2" class="px-4 py-2.5 font-extrabold text-stone-800 uppercase tracking-wider text-[11px]">Technical Specifications</th>
              </tr>
              @foreach($specRows as $row)
                <tr class="border-b border-stone-100 hover:bg-stone-50/40 transition-colors">
                  <td class="px-4 py-3 font-semibold text-stone-500">{{ $row['label'] ?: 'Detail' }}</td>
                  <td class="px-4 py-3 font-bold text-stone-900">{{ $row['value'] ?: '—' }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    @endif

    {{-- Tab 3: Shipping & Warranty --}}
    <div id="pdpTabPaneDelivery" class="pdp-tab-pane hidden space-y-4">
      {{-- Every card reads the same settings as the delivery box above, so the two never disagree --}}
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
        @if($authenticLabel !== '')
          <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200/80 flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-white border border-stone-200 text-brand-600 flex items-center justify-center shrink-0"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg></div>
            <div>
              <h4 class="text-sm font-bold text-stone-900 mb-0.5">{{ $authenticLabel }}</h4>
              <p class="text-xs text-stone-500 leading-relaxed">Checked by our team and packed with care before it leaves us.</p>
            </div>
          </div>
        @endif
        <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200/80 flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-white border border-stone-200 text-brand-600 flex items-center justify-center shrink-0"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M1 3h15v13H1zM16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg></div>
            <div>
              <h4 class="text-sm font-bold text-stone-900 mb-0.5">Delivery</h4>
              <p class="text-xs text-stone-500 leading-relaxed">@if($product->free_delivery)Free delivery on this product. @endif{{ $insideLabel }}: {{ $insideTime }}@unless($product->free_delivery) ({{ money(setting('shipping_inside_dhaka', 60)) }})@endunless. {{ $outsideLabel }}: {{ $outsideTime }}@unless($product->free_delivery) ({{ money(setting('shipping_outside_dhaka', 120)) }})@endunless.</p>
            </div>
          </div>
        @if($codEnabled || $onlineMethods->isNotEmpty())
          <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200/80 flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-white border border-stone-200 text-brand-600 flex items-center justify-center shrink-0"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg></div>
            <div>
              <h4 class="text-sm font-bold text-stone-900 mb-0.5">Payment</h4>
              <p class="text-xs text-stone-500 leading-relaxed">@if($codEnabled)Pay cash when your order arrives{{ $onlineMethods->isNotEmpty() ? ', or pay with ' . $onlineMethodsText : '' }}.@else Pay with {{ $onlineMethodsText }}.@endif</p>
            </div>
          </div>
        @endif
        @if($returnText !== '')
          <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200/80 flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-white border border-stone-200 text-brand-600 flex items-center justify-center shrink-0"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg></div>
            <div>
              <h4 class="text-sm font-bold text-stone-900 mb-0.5">{{ $returnText }}</h4>
              <p class="text-xs text-stone-500 leading-relaxed">Something wrong with your order? Tell us and we will sort it out.@if($returnsPage) <a href="{{ route('page', $returnsPage->slug) }}" class="underline underline-offset-2 hover:text-stone-800">Read the return policy</a>@endif</p>
            </div>
          </div>
        @endif
      </div>
    </div>

    {{-- Clean Scoped CSS for Rich Content --}}
    <style>
      .product-rich-description img {
        max-width: 100%;
        height: auto;
        border-radius: 0 !important;
        margin: 1.25rem 0;
        box-shadow: 0 4px 20px rgba(0,0,0,0.04);
      }
      .product-rich-description iframe {
        max-width: 100%;
        border-radius: 0 !important;
      }
      .product-rich-description video {
        max-width: 100%;
        border-radius: 0 !important;
        margin: 1.25rem 0;
      }
      .product-rich-description .aspect-video {
        border-radius: 0 !important;
      }
      .product-rich-description figure {
        border-radius: 0 !important;
      }
      .product-rich-description table {
        width: 100%;
        border-collapse: collapse;
        margin: 1.25rem 0;
        border-radius: 1rem;
        overflow: hidden;
        border: 1px solid #e7e5e4;
      }
      .product-rich-description table th,
      .product-rich-description table td {
        padding: 0.625rem 0.875rem;
        border: 1px solid #e7e5e4;
      }
      .product-rich-description blockquote {
        border-left: 3px solid #0f766e;
        padding-left: 1rem;
        font-style: italic;
        color: #44403c;
        margin: 1rem 0;
      }
      .product-rich-description ul {
        list-style-type: disc;
        padding-left: 1.5rem;
        margin: 0.75rem 0;
      }
      .product-rich-description ol {
        list-style-type: decimal;
        padding-left: 1.5rem;
        margin: 0.75rem 0;
      }
      .product-rich-description h2,
      .product-rich-description h3,
      .product-rich-description h4 {
        font-weight: 800;
        color: #0c0a09;
        margin-top: 1.5rem;
        margin-bottom: 0.5rem;
      }
      .product-rich-description a {
        color: #0f766e;
        text-decoration: underline;
        font-weight: 600;
      }
      .product-rich-description .desc-media-toolbar {
        display: none !important;
      }

      /* "Choose a colour first": a short shake on the option group (added by storefront.js) */
      @keyframes pdpAttn {
        0%, 100% { transform: translateX(0); }
        20%, 60% { transform: translateX(-6px); }
        40%, 80% { transform: translateX(6px); }
      }
      .pdp-attn { animation: pdpAttn .45s ease-in-out 2; }
      @media (prefers-reduced-motion: reduce) { .pdp-attn { animation: none; } }

      /* Eye-Catching Shimmer & Breathing Motion on BUY NOW Button */
      @keyframes buyNowShimmer {
        0% {
          transform: translateX(-160%) skewX(-20deg);
        }
        26%, 100% {
          transform: translateX(260%) skewX(-20deg);
        }
      }

      @keyframes buyNowPulseMotion {
        0%, 100% {
          box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.16), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
          transform: scale(1);
        }
        50% {
          box-shadow: 0 6px 10px -2px rgba(0, 0, 0, 0.2), 0 3px 6px -2px rgba(0, 0, 0, 0.1);
          transform: scale(1.015);
        }
      }

      .buy-now-cta-effect {
        position: relative !important;
        overflow: hidden !important;
        animation: buyNowPulseMotion 3.2s ease-in-out infinite;
      }

      .buy-now-cta-effect::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 60%;
        height: 100%;
        background: linear-gradient(
          90deg,
          rgba(255, 255, 255, 0) 0%,
          rgba(255, 255, 255, 0.35) 50%,
          rgba(255, 255, 255, 0) 100%
        );
        animation: buyNowShimmer 3.2s cubic-bezier(0.4, 0, 0.2, 1) infinite;
        pointer-events: none;
        z-index: 1;
      }

      .buy-now-cta-effect > * {
        position: relative;
        z-index: 2;
        pointer-events: auto;
      }

      .buy-now-cta-effect:disabled {
        animation: none !important;
        box-shadow: none !important;
        transform: none !important;
        opacity: 0.5 !important;
        cursor: not-allowed !important;
        pointer-events: none !important;
        background-color: #e7e5e4 !important;
        color: #a8a29e !important;
      }

      .buy-now-cta-effect:disabled::after {
        display: none !important;
      }

      .buy-now-cta-effect:hover {
        animation-play-state: paused;
        transform: translateY(-1px) scale(1.01);
        box-shadow: 0 6px 12px -2px rgba(0, 0, 0, 0.25) !important;
      }

      .buy-now-cta-effect:active {
        transform: scale(0.97) !important;
      }
    </style>
  </section>

  {{-- Customer Reviews & Feedback Section. In launch mode (Admin → Homepage → Launch mode) a product with no
       reviews yet leaves it out instead of showing an empty box, unless this customer can write one now. --}}
  @php
    $showReviews = ! \App\Support\LaunchMode::isOn() || $reviews->isNotEmpty() || session('status')
      || $errors->hasAny(['rating', 'author_name', 'author_email', 'title', 'body', 'review_body'])
      || (auth()->check() && $hasPurchased && ! $alreadyReviewed);
  @endphp
  @if($showReviews)
  <section id="reviews" class="mt-10 rounded-2xl border border-stone-200/80 bg-white p-5 sm:p-8 shadow-2xs space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-stone-100 pb-5">
      <div>
        <h2 class="text-lg sm:text-xl font-bold text-stone-900 tracking-tight">Customer reviews</h2>
        <p class="text-xs sm:text-sm text-stone-500 mt-0.5">From buyers who purchased this product</p>
        @if($ratingCount > 0)
          <p class="flex items-center gap-2 mt-2" data-reviews-summary>
            <span class="text-2xl font-black text-stone-900 leading-none">{{ number_format($ratingAvg, 1) }}</span>
            <span class="text-amber-400 text-base tracking-tight" aria-hidden="true">@for($s = 1; $s <= 5; $s++){{ $s <= round($ratingAvg) ? '★' : '☆' }}@endfor</span>
            <span class="text-xs sm:text-sm text-stone-500">out of 5 · {{ $ratingCount }} {{ $ratingCount === 1 ? 'review' : 'reviews' }}</span>
          </p>
        @endif
      </div>

      <div class="flex items-center gap-3">
        @if(auth()->check() && $alreadyReviewed)
          <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold shadow-2xs">
            ✓ Feedback Submitted
          </span>
        @elseif(auth()->check() && ! $hasPurchased)
          <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-stone-50 text-stone-500 border border-stone-200 text-xs font-medium" title="Only customers who purchased this item can leave a review">
            🔒 Verified Buyers Only
          </span>
        @elseif(! auth()->check())
          {{-- Posting a review needs an account, so a guest is sent to log in instead of filling a form that cannot be sent --}}
          <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-xl bg-white hover:bg-stone-50 border border-stone-200 hover:border-stone-300 text-stone-800 font-bold text-xs sm:text-sm px-4 py-2.5 transition-all" data-review-login>
            Log in to write a review
          </a>
        @else
          <button type="button" id="toggleReviewFormBtn" class="inline-flex items-center gap-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs sm:text-sm px-4 py-2.5 shadow-2xs transition-all cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            <span>Write a Review</span>
          </button>
        @endif
      </div>
    </div>

    @if(session('status'))
      <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm p-3.5 font-semibold rounded-xl">
        ✓ {{ session('status') }}
      </div>
    @endif

    {{-- Review Submission Form (Classic Card) --}}
    @php $reviewFields = ['rating', 'author_name', 'author_email', 'title', 'body']; @endphp
    <div id="reviewFormDrawer" class="{{ $errors->hasAny(array_merge($reviewFields, ['review_body'])) ? '' : 'hidden' }} rounded-2xl bg-white border border-stone-200/90 p-5 sm:p-7 shadow-xs space-y-5">
      <div class="flex items-center justify-between border-b border-stone-100 pb-4">
        <div>
          <h3 class="font-extrabold text-base sm:text-lg text-stone-900 flex items-center gap-2">
            <span class="w-1.5 h-4 bg-brand-600 rounded-full"></span>
            <span>Write a Customer Review</span>
          </h3>
          <p class="text-xs text-stone-500 mt-0.5">Please share your honest feedback about this product</p>
        </div>
        <button type="button" id="closeReviewFormBtn" class="inline-flex items-center gap-1 text-xs font-bold text-stone-500 hover:text-stone-800 bg-stone-100 hover:bg-stone-200 px-3 py-1.5 rounded-lg transition-colors cursor-pointer">
          <span>Cancel</span> ✕
        </button>
      </div>

      <form method="POST" action="{{ route('product.reviews.store', $product) }}" class="space-y-4">
        @csrf

        {{-- Anything wrong with the form is listed here, so the form never closes without saying why --}}
        @if($errors->hasAny($reviewFields))
          <ul class="text-xs text-red-600 font-semibold bg-red-50 border border-red-200 p-2.5 rounded-xl space-y-1" data-review-errors>
            @foreach($reviewFields as $reviewField)
              @foreach($errors->get($reviewField) as $reviewError)
                <li>{{ $reviewError }}</li>
              @endforeach
            @endforeach
          </ul>
        @endif

        {{-- Classic Interactive Star Rating --}}
        <div>
          <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
            Rating <span class="text-red-500">*</span>
          </label>
          <input type="hidden" name="rating" id="reviewRatingInput" value="{{ old('rating', 5) }}">
          
          <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-1" id="starRatingContainer">
              @for($i = 1; $i <= 5; $i++)
                <button type="button" data-star-value="{{ $i }}" class="star-rating-btn p-1 text-stone-200 hover:scale-110 transition-transform focus:outline-none cursor-pointer" aria-label="{{ $i }} Stars">
                  <svg class="w-7 h-7 star-svg {{ $i <= old('rating', 5) ? 'text-amber-400 fill-amber-400' : 'text-stone-200 fill-stone-200' }}" viewBox="0 0 20 20">
                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                  </svg>
                </button>
              @endfor
            </div>
            <span id="starRatingLabel" class="text-xs font-extrabold text-amber-800 bg-amber-50 border border-amber-200/80 px-2.5 py-1 rounded-md">
              {{ old('rating', 5) }}.0 / 5.0 (Excellent)
            </span>
          </div>
        </div>

        {{-- Author Name & Email (No Headline Field) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1">
              Your Name <span class="text-red-500">*</span>
            </label>
            <input name="author_name" value="{{ old('author_name', auth()->user()?->name) }}" required placeholder="e.g. Asif Chowdhury" class="w-full rounded-xl border border-stone-200 bg-stone-50/50 hover:bg-white focus:bg-white px-3.5 py-2.5 text-xs sm:text-sm text-stone-800 focus:border-brand-500 focus:ring-2 focus:ring-brand-200/50 focus:outline-none transition-all" />
          </div>
          <div>
            <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1">
              Checkout Email <span class="text-red-500">*</span>
            </label>
            <input type="email" name="author_email" value="{{ old('author_email', auth()->user()?->email) }}" required placeholder="Enter email used when ordering" class="w-full rounded-xl border border-stone-200 bg-stone-50/50 hover:bg-white focus:bg-white px-3.5 py-2.5 text-xs sm:text-sm text-stone-800 focus:border-brand-500 focus:ring-2 focus:ring-brand-200/50 focus:outline-none transition-all" />
          </div>
        </div>

        {{-- Feedback Body --}}
        <div>
          <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1">
            Your Review <span class="text-red-500">*</span>
          </label>
          <textarea name="body" rows="4" required placeholder="Write your review here. What did you think about the product quality, fit, and delivery?" class="w-full rounded-xl border border-stone-200 bg-stone-50/50 hover:bg-white focus:bg-white px-3.5 py-2.5 text-xs sm:text-sm text-stone-800 focus:border-brand-500 focus:ring-2 focus:ring-brand-200/50 focus:outline-none transition-all">{{ old('body') }}</textarea>
          @error('review_body')
            <p class="text-xs text-red-600 mt-1.5 font-semibold flex items-center gap-1.5 bg-red-50 border border-red-200 p-2.5 rounded-xl">
              <span>⚠️</span> <span>{{ $message }}</span>
            </p>
          @enderror
        </div>

        {{-- Submit Button --}}
        <div class="flex items-center justify-between pt-2 border-t border-stone-100">
          <span class="text-[11px] text-stone-400 flex items-center gap-1">
            <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            Verified purchase check enabled
          </span>
          <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs sm:text-sm px-6 py-2.5 shadow-2xs transition-all cursor-pointer rounded-xl">
            Submit Review
          </button>
        </div>
      </form>
    </div>

    {{-- Reviews List Feed --}}
    @if($reviews->isNotEmpty())
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($reviews as $rev)
          <div class="rounded-2xl border border-stone-200/80 bg-white p-4 sm:p-5 shadow-2xs space-y-3">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-1 text-amber-400 text-sm">
                @php $rScore = (int) ($rev->rating ?: 5); @endphp
                @for($s = 1; $s <= 5; $s++)
                  <span>{{ $s <= $rScore ? '★' : '☆' }}</span>
                @endfor
                <span class="text-xs font-bold text-stone-700 ml-1">{{ $rScore }}.0</span>
              </div>
              <span class="text-[11px] text-stone-400">{{ $rev->created_at?->diffForHumans() ?? 'Recent' }}</span>
            </div>

            @if($rev->title)
              <h4 class="font-extrabold text-sm text-stone-900 leading-snug">{{ $rev->title }}</h4>
            @endif

            <p class="text-xs sm:text-sm text-stone-600 leading-relaxed font-normal">
              “{{ $rev->body }}”
            </p>

            <div class="flex items-center gap-2 pt-2 border-t border-stone-100">
              <div class="h-7 w-7 rounded-full bg-brand-50 text-brand-700 font-extrabold text-[11px] grid place-items-center shrink-0 border border-brand-200">
                {{ mb_strtoupper(mb_substr($rev->author_name, 0, 1)) }}
              </div>
              <span class="font-bold text-xs text-stone-800">{{ $rev->author_name }}</span>
              <span class="inline-flex items-center gap-0.5 text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200/70">
                ✓ Verified
              </span>
            </div>
          </div>
        @endforeach
      </div>

      @if($reviews->hasPages())
        <div class="pt-4 flex justify-center">
          {{ $reviews->links() }}
        </div>
      @endif
    @else
      <div class="rounded-2xl border border-dashed border-stone-200 p-8 text-center space-y-2">
        <div class="text-2xl">💬</div>
        <h4 class="font-bold text-sm text-stone-800">No customer reviews yet</h4>
        <p class="text-xs text-stone-500">Have you purchased this product? Be the first to share your feedback!</p>
      </div>
    @endif
  </section>
  @endif

  {{-- Related Products: one row that slides by itself, ending in a See all card --}}
  @if($related->isNotEmpty())
    <section class="mt-10" data-related>
      <div class="flex items-end justify-between mb-4 sm:mb-6 gap-3">
        <h2 class="text-base sm:text-xl font-medium text-stone-900 leading-tight">You may also like</h2>
      </div>
      <div class="flex gap-2.5 sm:gap-4 overflow-x-auto snap-x snap-mandatory no-scrollbar scroll-smooth scroll-px-3 sm:scroll-px-0 -mx-3 px-3 sm:mx-0 sm:px-0 pb-1" data-auto-row>
        @foreach($related as $rel)
          <div class="prow-item w-[calc((100%-0.625rem)/2)] shrink-0 snap-start sm:w-[calc((100%-2rem)/3)] lg:w-[calc((100%-3rem)/4)] grid min-w-0">
            @include('storefront.partials.product-card', ['product' => $rel])
          </div>
        @endforeach
        @if($product->category)
          <a href="{{ route('shop.category', $product->category) }}" class="prow-item w-[calc((100%-0.625rem)/2)] shrink-0 snap-start sm:w-[calc((100%-2rem)/3)] lg:w-[calc((100%-3rem)/4)] flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-stone-300 bg-stone-50/80 hover:border-brand-500/50 text-stone-800 hover:text-brand-600 transition-colors p-4 text-center" data-row-see-all>
            <span class="h-11 w-11 rounded-full bg-white border border-stone-200 flex items-center justify-center shadow-2xs">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </span>
            <span class="text-sm font-bold leading-snug">See all<br>{{ $product->category->name }}</span>
          </a>
        @endif
      </div>
    </section>
  @endif

  {{-- Image Lightbox Modal --}}
  {{-- Full-screen viewer: swipe or arrows for the next photo; pinch, double-tap, click or scroll to zoom; drag to look around --}}
  <style>
    #imageLightboxModal { position: fixed; inset: 0; z-index: 70; background: rgba(12,10,9,.96); opacity: 0; transition: opacity .25s ease; user-select: none; -webkit-user-select: none; }
    #imageLightboxModal.is-open { opacity: 1; }
    #lbStage { position: absolute; inset: 0; overflow: hidden; display: flex; align-items: center; justify-content: center; touch-action: none; }
    #lightboxImg { max-width: 100%; max-height: 100%; object-fit: contain; transform-origin: center center; will-change: transform; cursor: zoom-in; -webkit-user-drag: none; }
    #imageLightboxModal.is-zoomed #lightboxImg { cursor: grab; }
    #imageLightboxModal.is-zoomed #lightboxImg:active { cursor: grabbing; }
    .lb-btn { position: absolute; z-index: 2; width: 44px; height: 44px; border-radius: 9999px; border: 0; display: flex; align-items: center; justify-content: center; color: #fff; background: rgba(255,255,255,.14); cursor: pointer; transition: background .15s ease; -webkit-backdrop-filter: blur(8px); backdrop-filter: blur(8px); }
    .lb-btn:hover { background: rgba(255,255,255,.26); }
    .lb-btn svg { width: 20px; height: 20px; }
    #closeLightbox { top: max(12px, env(safe-area-inset-top)); right: 12px; }
    #lbPrev { left: 12px; top: 50%; transform: translateY(-50%); }
    #lbNext { right: 12px; top: 50%; transform: translateY(-50%); }
    #lbCount { position: absolute; z-index: 2; top: max(22px, calc(env(safe-area-inset-top) + 10px)); left: 16px; color: rgba(255,255,255,.85); font-size: 13px; font-weight: 600; letter-spacing: .04em; font-variant-numeric: tabular-nums; pointer-events: none; }
    #lbHint { position: absolute; z-index: 2; left: 50%; bottom: max(20px, env(safe-area-inset-bottom)); transform: translateX(-50%); padding: 6px 14px; border-radius: 9999px; background: rgba(255,255,255,.14); color: rgba(255,255,255,.9); font-size: 12px; white-space: nowrap; pointer-events: none; transition: opacity .3s ease; }
    #imageLightboxModal.is-zoomed #lbHint, #imageLightboxModal.is-zoomed .lb-nav { opacity: 0; pointer-events: none; }
    @media (max-width: 639px) { .lb-nav { display: none; } }
  </style>
  <div id="imageLightboxModal" class="hidden" role="dialog" aria-modal="true" aria-label="Product photos" aria-hidden="true">
    <div id="lbStage">
      <img id="lightboxImg" src="" alt="{{ $product->name }}" draggable="false" />
    </div>
    @if($product->images->count() > 1)
      <span id="lbCount"></span>
      <button type="button" id="lbPrev" class="lb-btn lb-nav" aria-label="Previous photo">
        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
      </button>
      <button type="button" id="lbNext" class="lb-btn lb-nav" aria-label="Next photo">
        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
      </button>
    @endif
    <button type="button" id="closeLightbox" class="lb-btn" aria-label="Close">
      <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6 6 18"/></svg>
    </button>
    <span id="lbHint"></span>
  </div>

  {{-- Mobile & Tablet Floating Action Buttons (`lg:hidden`) - Floating with No Background Below --}}
  <div id="stickyMobileBar" class="lg:hidden fixed bottom-6 sm:bottom-7 left-4 right-4 sm:left-6 sm:right-6 z-50 pointer-events-none transition-all duration-300 ease-out transform translate-y-28 opacity-0" style="bottom: max(1.5rem, calc(env(safe-area-inset-bottom, 0px) + 1.25rem));">
    <div class="max-w-md mx-auto grid grid-cols-2 gap-2.5 sm:gap-3 w-full pointer-events-auto">
      {{-- Add to Cart (Brand Orange Floating Pill Button) --}}
      <button type="button" id="stickyBarAddToCart" class="h-12 bg-white hover:bg-brand-50 active:scale-[0.98] text-brand-700 font-extrabold text-xs sm:text-sm uppercase tracking-wider shadow-md transition-all flex items-center justify-center gap-2 cursor-pointer border-2 border-brand-600 disabled:border-stone-200 select-none touch-manipulation disabled:bg-stone-200 disabled:text-stone-400 disabled:cursor-not-allowed disabled:pointer-events-none disabled:shadow-none rounded-xl" @disabled($isOutOfStock)>
        <svg class="w-4 h-4 shrink-0 relative z-10 pointer-events-auto" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
        <span id="stickyBarAddToCartText" class="relative z-10 pointer-events-auto select-none">{{ $isOutOfStock ? 'Out of Stock' : 'Add To Cart' }}</span>
      </button>

      {{-- Buy Now (Solid Black Floating Pill Button) --}}
      <button type="button" id="stickyBarBuyNow" class="buy-now-cta-effect h-12 bg-stone-950 hover:bg-black active:scale-[0.98] text-white font-extrabold text-xs sm:text-sm uppercase tracking-wider shadow-md transition-all flex items-center justify-center gap-1.5 cursor-pointer border border-white/10 select-none touch-manipulation disabled:bg-stone-200 disabled:text-stone-400 disabled:cursor-not-allowed disabled:pointer-events-none disabled:shadow-none rounded-xl" @disabled($isOutOfStock)>
        <span id="stickyBarBuyNowText" class="relative z-10 pointer-events-auto select-none">{{ $isOutOfStock ? 'Out of Stock' : 'Buy Now' }}</span>
      </button>
    </div>
  </div>
</main>
@endsection

@push('scripts')
<script>
(function() {
  const thumbBtns = Array.from(document.querySelectorAll('.gallery-thumb-btn'));
  const mainImg = document.getElementById('galleryMain');
  const prevBtn = document.getElementById('pdPrevImg');
  const nextBtn = document.getElementById('pdNextImg');
  const modal = document.getElementById('imageLightboxModal');
  const lightboxImg = document.getElementById('lightboxImg');
  const closeBtn = document.getElementById('closeLightbox');

  if (!thumbBtns.length || !mainImg) return;

  let currentIndex = 0;

  function setActiveImage(index) {
    if (index < 0) index = thumbBtns.length - 1;
    if (index >= thumbBtns.length) index = 0;
    currentIndex = index;

    const btn = thumbBtns[currentIndex];
    const src = btn.getAttribute('data-thumb');
    const videoSrc = btn.getAttribute('data-video');
    const galleryVideo = document.getElementById('galleryVideo');
    if (videoSrc && galleryVideo) {
      if (galleryVideo.getAttribute('src') !== videoSrc) galleryVideo.setAttribute('src', videoSrc);
      galleryVideo.classList.remove('hidden');
      galleryVideo.play().catch(() => {});
    } else {
      if (galleryVideo) { galleryVideo.pause(); galleryVideo.classList.add('hidden'); }
      if (src) mainImg.src = src;
    }

    const counterEl = document.getElementById('galleryCurrentIdx');
    if (counterEl) counterEl.textContent = currentIndex + 1;

    document.querySelectorAll('[data-gallery-dots] [data-dot]').forEach((dot, i) => {
      const on = i === currentIndex;
      dot.classList.toggle('w-5', on);
      dot.classList.toggle('bg-white', on);
      dot.classList.toggle('w-1.5', !on);
      dot.classList.toggle('bg-white/60', !on);
    });

    thumbBtns.forEach((x, i) => {
      const oldIndicator = x.querySelector('[data-thumb-indicator]');
      if (oldIndicator) oldIndicator.remove();
      const check = x.querySelector('[data-active-check]');
      if (check) check.remove();

      if (i === currentIndex) {
        x.classList.add('opacity-100', 'ring-2', 'ring-stone-900', 'ring-offset-1');
        x.classList.remove('opacity-75');
      } else {
        x.classList.remove('opacity-100', 'ring-2', 'ring-stone-900', 'ring-offset-1');
        x.classList.add('opacity-75');
      }
    });
  }

  thumbBtns.forEach((btn, index) => {
    btn.addEventListener('click', () => setActiveImage(index));
  });

  document.querySelectorAll('[data-gallery-dots] [data-dot]').forEach((dot) => {
    dot.addEventListener('click', (e) => { e.stopPropagation(); setActiveImage(parseInt(dot.dataset.dot, 10) || 0); });
  });

  if (prevBtn) prevBtn.addEventListener('click', () => setActiveImage(currentIndex - 1));
  if (nextBtn) nextBtn.addEventListener('click', () => setActiveImage(currentIndex + 1));

  // Touch Swipe Gesture for Mobile & Tablet
  const galleryFrame = mainImg.closest('.aspect-square') || mainImg.parentElement;
  if (galleryFrame) {
    let touchStartX = 0;
    let touchStartY = 0;
    let touchEndX = 0;
    let touchEndY = 0;

    galleryFrame.addEventListener('touchstart', (e) => {
      if (e.touches && e.touches[0]) {
        touchStartX = e.touches[0].clientX;
        touchStartY = e.touches[0].clientY;
      }
    }, { passive: true });

    galleryFrame.addEventListener('touchend', (e) => {
      if (e.changedTouches && e.changedTouches[0]) {
        touchEndX = e.changedTouches[0].clientX;
        touchEndY = e.changedTouches[0].clientY;
        const diffX = touchEndX - touchStartX;
        const diffY = touchEndY - touchStartY;
        if (Math.abs(diffX) > 35 && Math.abs(diffX) > Math.abs(diffY)) {
          if (diffX < 0) {
            setActiveImage(currentIndex + 1);
          } else {
            setActiveImage(currentIndex - 1);
          }
        }
      }
    }, { passive: true });
  }

  if (mainImg && modal && lightboxImg) {
    const stage = document.getElementById('lbStage');
    const lbPrev = document.getElementById('lbPrev');
    const lbNext = document.getElementById('lbNext');
    const lbCount = document.getElementById('lbCount');
    const lbHint = document.getElementById('lbHint');
    const touchFirst = window.matchMedia('(pointer: coarse)').matches;
    const many = thumbBtns.length > 1;
    const MAX_ZOOM = 4, TAP_ZOOM = 2.5;
    let lbIndex = 0, scale = 1, tx = 0, ty = 0;
    const pointers = new Map();
    let drag = null, pinch = null, lastTap = 0;

    if (lbHint) lbHint.textContent = touchFirst
      ? (many ? 'Double-tap or pinch to zoom · swipe for more' : 'Double-tap or pinch to zoom')
      : 'Click or scroll to zoom';

    function apply(animate) {
      lightboxImg.style.transition = animate ? 'transform .25s ease' : 'none';
      lightboxImg.style.transform = `translate(${tx}px, ${ty}px) scale(${scale})`;
      modal.classList.toggle('is-zoomed', scale > 1.01);
    }

    // Keep a zoomed photo from being dragged off the screen.
    function clampPan() {
      const r = stage.getBoundingClientRect();
      const mx = Math.max(0, (lightboxImg.offsetWidth * scale - r.width) / 2);
      const my = Math.max(0, (lightboxImg.offsetHeight * scale - r.height) / 2);
      tx = Math.min(mx, Math.max(-mx, tx));
      ty = Math.min(my, Math.max(-my, ty));
    }

    // Zoom so the point under (clientX, clientY) stays where it is.
    function zoomAt(next, clientX, clientY, animate) {
      const r = stage.getBoundingClientRect();
      const px = clientX - (r.left + r.width / 2), py = clientY - (r.top + r.height / 2);
      next = Math.min(MAX_ZOOM, Math.max(1, next));
      tx = px - (px - tx) * next / scale;
      ty = py - (py - ty) * next / scale;
      scale = next;
      if (scale === 1) { tx = 0; ty = 0; }
      clampPan();
      apply(animate);
    }

    function resetZoom(animate) { scale = 1; tx = 0; ty = 0; apply(animate); }

    function show(i, dir) {
      const n = thumbBtns.length;
      lbIndex = (i + n) % n;
      // The photo viewer skips video slides
      for (let guard = n; guard > 0 && thumbBtns[lbIndex].hasAttribute('data-video'); guard--) {
        lbIndex = (lbIndex + (dir || 1) + n) % n;
      }
      resetZoom(false);
      lightboxImg.src = thumbBtns[lbIndex].getAttribute('data-thumb') || mainImg.src;
      if (lbCount) lbCount.textContent = (lbIndex + 1) + ' / ' + n;
      setActiveImage(lbIndex); // the page gallery follows, so closing lands on the same photo
    }

    function openViewer() {
      show(currentIndex);
      modal.classList.remove('hidden');
      modal.setAttribute('aria-hidden', 'false');
      document.documentElement.style.overflow = 'hidden';
      requestAnimationFrame(() => modal.classList.add('is-open'));
    }

    function hideModal() {
      modal.classList.remove('is-open');
      modal.setAttribute('aria-hidden', 'true');
      document.documentElement.style.overflow = '';
      pointers.clear(); drag = null; pinch = null;
      setTimeout(() => { modal.classList.add('hidden'); resetZoom(false); }, 250);
    }

    function toggleZoom(clientX, clientY) {
      if (scale > 1.01) resetZoom(true);
      else zoomAt(TAP_ZOOM, clientX, clientY, true);
    }

    mainImg.classList.add('cursor-pointer');
    mainImg.addEventListener('click', openViewer);
    if (closeBtn) closeBtn.addEventListener('click', hideModal);
    if (lbPrev) lbPrev.addEventListener('click', () => show(lbIndex - 1, -1));
    if (lbNext) lbNext.addEventListener('click', () => show(lbIndex + 1));

    function midpoint() {
      const [a, b] = Array.from(pointers.values());
      return { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2, d: Math.hypot(a.x - b.x, a.y - b.y) || 1 };
    }

    function startDrag(p) { drag = { x: p.x, y: p.y, tx, ty, moved: false, onImage: p.onImage }; }

    stage.addEventListener('pointerdown', (e) => {
      if (e.pointerType === 'mouse' && e.button !== 0) return;
      stage.setPointerCapture(e.pointerId);
      pointers.set(e.pointerId, { x: e.clientX, y: e.clientY, onImage: e.target === lightboxImg });
      if (pointers.size === 2) {
        const m = midpoint();
        pinch = { d: m.d, scale, x: m.x, y: m.y };
        drag = null;
      } else if (pointers.size === 1) {
        startDrag(pointers.get(e.pointerId));
      }
    });

    stage.addEventListener('pointermove', (e) => {
      if (!pointers.has(e.pointerId)) return;
      const p = pointers.get(e.pointerId);
      p.x = e.clientX; p.y = e.clientY;

      if (pinch && pointers.size >= 2) {
        const m = midpoint();
        zoomAt(pinch.scale * m.d / pinch.d, m.x, m.y, false);
        tx += m.x - pinch.x; ty += m.y - pinch.y;
        pinch.x = m.x; pinch.y = m.y;
        clampPan(); apply(false);
        return;
      }
      if (!drag) return;
      const dx = p.x - drag.x, dy = p.y - drag.y;
      if (Math.abs(dx) + Math.abs(dy) > 6) drag.moved = true;
      if (!drag.moved) return;
      if (scale > 1.01) {
        tx = drag.tx + dx; ty = drag.ty + dy;
        clampPan();
      } else {
        // Not zoomed: the photo follows the finger sideways (swipe) or downwards (swipe to close).
        const sideways = Math.abs(dx) > Math.abs(dy);
        tx = sideways && many ? dx : 0;
        ty = sideways ? 0 : Math.max(0, dy);
      }
      apply(false);
    });

    function endPointer(e) {
      if (!pointers.has(e.pointerId)) return;
      pointers.delete(e.pointerId);

      if (pinch) {
        if (pointers.size === 1) { pinch = null; startDrag(Array.from(pointers.values())[0]); drag.moved = true; }
        if (pointers.size === 0) pinch = null;
        if (scale < 1.05) resetZoom(true);
        return;
      }
      if (!drag || pointers.size) return;
      const d = drag; drag = null;
      if (e.type === 'pointercancel') { if (scale <= 1.01) resetZoom(true); return; }

      if (d.moved) {
        if (scale > 1.01) return;
        const dx = e.clientX - d.x, dy = e.clientY - d.y;
        if (many && Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy)) show(lbIndex + (dx < 0 ? 1 : -1), dx < 0 ? 1 : -1);
        else if (dy > 100 && dy > Math.abs(dx)) hideModal();
        else resetZoom(true);
        return;
      }

      // A tap: tapping the dark area closes; on the photo, double-tap (touch) or click (mouse) zooms.
      if (!d.onImage && scale <= 1.01) { hideModal(); return; }
      if (e.pointerType === 'mouse') { toggleZoom(e.clientX, e.clientY); return; }
      const now = Date.now();
      if (now - lastTap < 300) { lastTap = 0; toggleZoom(e.clientX, e.clientY); }
      else lastTap = now;
    }
    stage.addEventListener('pointerup', endPointer);
    stage.addEventListener('pointercancel', endPointer);

    stage.addEventListener('wheel', (e) => {
      e.preventDefault();
      zoomAt(scale * (e.deltaY < 0 ? 1.2 : 1 / 1.2), e.clientX, e.clientY, false);
    }, { passive: false });

    window.addEventListener('resize', () => { if (!modal.classList.contains('hidden')) { clampPan(); apply(false); } });
    document.addEventListener('keydown', (e) => {
      if (modal.classList.contains('hidden')) return;
      if (e.key === 'Escape') hideModal();
      else if (e.key === 'ArrowRight' && many) show(lbIndex + 1);
      else if (e.key === 'ArrowLeft' && many) show(lbIndex - 1, -1);
    });
  }

  window.selectProductImageByVariation = function(selectedAttrs, lastClickedVal) {
    if (!thumbBtns.length) return;

    // Collect all candidate values to test (last clicked value first, then remaining selected attributes)
    const candidates = [];
    if (lastClickedVal) {
      candidates.push(String(lastClickedVal).trim().toLowerCase());
    }
    if (selectedAttrs && typeof selectedAttrs === 'object') {
      Object.values(selectedAttrs).forEach(v => {
        if (v) {
          const s = String(v).trim().toLowerCase();
          if (!candidates.includes(s)) candidates.push(s);
        }
      });
    }

    if (!candidates.length) return;

    for (const target of candidates) {
      if (!target) continue;

      const foundIndex = thumbBtns.findIndex(btn => {
        const vTag = (btn.getAttribute('data-variation-tag') || btn.getAttribute('data-color') || '').trim().toLowerCase();
        const alt = (btn.getAttribute('data-alt') || '').trim().toLowerCase();

        // Exact variation tag match (e.g. 'xxl', 'xl', 'l', 'm', '500g', 'red')
        if (vTag && (vTag === target || vTag.split(/[\s,/-]+/).includes(target))) {
          return true;
        }

        // Alt text tag match (e.g. "Shoes — (XXL) — 1" or "Shoes XXL")
        if (alt && (alt.includes(`(${target})`) || alt.includes(`[${target}]`) || alt.includes(` ${target} `) || alt.endsWith(` ${target}`) || alt.startsWith(`${target} `) || alt === target)) {
          return true;
        }

        return false;
      });

      if (foundIndex !== -1) {
        setActiveImage(foundIndex);
        return;
      }
    }
  };

  window.selectProductImageByColor = function(colorVal) {
    window.selectProductImageByVariation({ color: colorVal }, colorVal);
  };
})();

(function() {
  window.productSkus = {!! $skusPayload->toJson(JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
})();

function findPdpMatchingSku(skus, selectedAttrs) {
  if (!skus || skus.length === 0) return null;
  const selKeys = Object.keys(selectedAttrs).filter(k => selectedAttrs[k]);
  if (selKeys.length === 0) return null;

  return skus.find(sku => {
    let attrs = sku.attributes || {};
    if (typeof attrs === 'string') {
      try { attrs = JSON.parse(attrs); } catch (e) { attrs = {}; }
    }
    const attrMap = {};
    Object.keys(attrs).forEach(k => {
      attrMap[String(k).trim().toLowerCase()] = String(attrs[k]).trim().toLowerCase();
    });

    return selKeys.every(k => {
      const targetVal = String(selectedAttrs[k] || '').trim().toLowerCase();
      const kLower = String(k).trim().toLowerCase();
      if (attrMap[kLower] === undefined) return true;
      return attrMap[kLower] === targetVal;
    });
  }) || null;
}

function syncPdpVariantStockAndPrice(lastClickedVal) {
  const priceEl = document.getElementById('pdPrice');
  const regEl = document.getElementById('pdRegularPrice');
  const badgeEl = document.getElementById('pdDiscountBadge');
  const imgBadgeEl = document.getElementById('pdImageDiscountBadge');
  const addBtn = document.getElementById('pdAddToCart');
  const buyBtn = document.getElementById('pdBuyNow');
  const btnText = document.getElementById('pdAddToCartText');

  if (!priceEl) return;

  const basePrice = parseFloat(priceEl.getAttribute('data-base-price') || '0');
  const baseReg = regEl ? parseFloat(regEl.getAttribute('data-base-regular') || '0') : 0;

  // Selected attributes
  const selectedAttrs = {};
  document.querySelectorAll('[data-variant-group]').forEach(group => {
    const activeBtn = group.querySelector('.variant-btn.is-selected');
    if (activeBtn) {
      const type = activeBtn.getAttribute('data-type') || group.getAttribute('data-variant-group');
      const val = activeBtn.getAttribute('data-value');
      if (type && val) {
        selectedAttrs[type] = val;
      }
    }
  });

  // Switch image to match clicked / selected variation
  if (typeof window.selectProductImageByVariation === 'function') {
    window.selectProductImageByVariation(selectedAttrs, lastClickedVal);
  }

  // Update option availability dynamically across groups
  if (window.productSkus && window.productSkus.length > 0) {
    document.querySelectorAll('[data-variant-group]').forEach(group => {
      const gType = group.getAttribute('data-variant-group');
      group.querySelectorAll('.variant-btn').forEach(btn => {
        const val = btn.getAttribute('data-value');
        const testAttrs = Object.assign({}, selectedAttrs, { [gType]: val });
        const matchingSku = findPdpMatchingSku(window.productSkus, testAttrs);

        let optionStock = 0;
        if (matchingSku) {
          optionStock = parseInt(matchingSku.stock, 10) || 0;
        } else {
          const skusWithOpt = window.productSkus.filter(s => {
            let attrs = s.attributes || {};
            if (typeof attrs === 'string') {
              try { attrs = JSON.parse(attrs); } catch (e) { attrs = {}; }
            }
            return Object.values(attrs).some(v => String(v).trim().toLowerCase() === String(val).trim().toLowerCase());
          });
          optionStock = skusWithOpt.reduce((sum, s) => sum + (parseInt(s.stock, 10) || 0), 0);
        }

        if (optionStock <= 0) {
          btn.disabled = true;
          btn.classList.add('opacity-40', 'line-through', 'cursor-not-allowed', 'pointer-events-none');
          btn.title = `${val} is out of stock`;
        } else {
          btn.disabled = false;
          btn.classList.remove('opacity-40', 'line-through', 'cursor-not-allowed', 'pointer-events-none');
          btn.title = '';
        }
      });
    });
  }

  // Find exact matching SKU combination
  const matchedSku = findPdpMatchingSku(window.productSkus, selectedAttrs);

  // The stock line beside the category follows the chosen variation once every option is picked
  const stockLine = document.getElementById('pdStockLine');
  if (stockLine) {
    if (stockLine.dataset.initial === undefined) stockLine.dataset.initial = stockLine.innerHTML;
    const groupCount = document.querySelectorAll('[data-variant-group]').length;
    const allPicked = groupCount > 0 && Object.keys(selectedAttrs).length === groupCount;
    if (matchedSku && allPicked) {
      const left = parseInt(matchedSku.stock, 10) || 0;
      if (left <= 0) {
        stockLine.innerHTML = '<span class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-rose-700 bg-rose-50 px-2.5 py-0.5 rounded-full"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Out of Stock</span>';
      } else if (left <= 5) {
        stockLine.innerHTML = '<span class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-amber-700 bg-amber-50 px-2.5 py-0.5 rounded-full"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Only ' + left + ' Left</span>';
      } else {
        stockLine.innerHTML = '<span class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> In Stock</span>';
      }
    } else {
      stockLine.innerHTML = stockLine.dataset.initial;
    }
  }

  let finalPrice = basePrice;
  let finalReg = baseReg;

  const hasSkus = window.productSkus && window.productSkus.length > 0;
  const totalSkuStock = hasSkus ? window.productSkus.reduce((sum, s) => sum + (parseInt(s.stock, 10) || 0), 0) : 0;
  const isProductOutOfStockServer = {{ $isOutOfStock ? 'true' : 'false' }};

  let isAvailable = !isProductOutOfStockServer;

  if (hasSkus) {
    if (totalSkuStock <= 0) {
      isAvailable = false;
    } else if (matchedSku) {
      isAvailable = (parseInt(matchedSku.stock, 10) || 0) > 0;
    } else {
      isAvailable = totalSkuStock > 0;
    }
  } else {
    isAvailable = !isProductOutOfStockServer;
  }

  if (matchedSku) {
    const skuSalePrice = parseFloat(matchedSku.sale_price);
    const skuRegPrice = parseFloat(matchedSku.regular_price);
    const adj = parseFloat(matchedSku.price_adjustment) || 0;

    if (!isNaN(skuSalePrice) && skuSalePrice > 0) {
      finalPrice = skuSalePrice;
    } else {
      finalPrice = Math.max(0, basePrice + adj);
    }

    if (!isNaN(skuRegPrice) && skuRegPrice > 0) {
      finalReg = skuRegPrice;
    } else if (baseReg > 0) {
      finalReg = Math.max(0, baseReg + adj);
    } else {
      finalReg = 0;
    }

    if (addBtn) addBtn.dataset.skuId = matchedSku.id;
  }

  const availStock = matchedSku ? matchedSku.stock : 99;
  const maxAllowed = Math.min(3, availStock);
  const qtyInput = document.getElementById('pdQty');
  if (qtyInput && parseInt(qtyInput.value, 10) > maxAllowed) {
    qtyInput.value = Math.max(1, maxAllowed);
  }

  // Currency Formatter Helper
  const pdpCurrency = {!! json_encode(currency_symbol(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const formatMoney = (num) => pdpCurrency + (Number(num) % 1 === 0 ? Number(num).toLocaleString('en-US') : Number(num).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));

  // Update Offer / Sale Price element
  priceEl.textContent = formatMoney(finalPrice);

  // Calculate discount percent accurately
  const hasDiscount = finalReg > finalPrice && finalReg > 0;
  const discPercent = hasDiscount ? Math.round(((finalReg - finalPrice) / finalReg) * 100) : 0;
  const savedAmount = Math.max(0, finalReg - finalPrice);

  // Update Regular / MRP Price element
  if (regEl) {
    if (hasDiscount) {
      regEl.textContent = formatMoney(finalReg);
      regEl.classList.remove('hidden');
    } else {
      regEl.classList.add('hidden');
    }
  }

  // Update "Save X%" Badge next to price
  if (badgeEl) {
    if (hasDiscount && discPercent > 0) {
      badgeEl.textContent = `Save ${discPercent}%`;
      badgeEl.classList.remove('hidden');
    } else {
      badgeEl.classList.add('hidden');
    }
  }

  // Update Image Overlay "X% OFF" Badge
  if (imgBadgeEl) {
    if (hasDiscount && discPercent > 0) {
      imgBadgeEl.textContent = `${discPercent}% OFF`;
      imgBadgeEl.closest('#pdImageDiscountWrap')?.classList.remove('hidden');
    } else {
      imgBadgeEl.closest('#pdImageDiscountWrap')?.classList.add('hidden');
    }
  }

  const pdpDefaultCta = {!! json_encode($product->is_combo ? 'Add Combo To Cart' : (string) setting('default_cta_text', 'Add To Cart'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  if (addBtn) {
    addBtn.disabled = !isAvailable;
    if (btnText) btnText.textContent = isAvailable ? pdpDefaultCta : 'Out of Stock';
  }
  if (buyBtn) {
    buyBtn.disabled = !isAvailable;
    const buyBtnText = document.getElementById('pdBuyNowText') || buyBtn.querySelector('span');
    if (buyBtnText) buyBtnText.textContent = isAvailable ? 'Buy Now' : 'Out of Stock';
  }

  const stickyAddBtn = document.getElementById('stickyBarAddToCart');
  const stickyBuyBtn = document.getElementById('stickyBarBuyNow');
  if (stickyAddBtn) {
    stickyAddBtn.disabled = !isAvailable;
    const sAddText = document.getElementById('stickyBarAddToCartText') || stickyAddBtn.querySelector('span');
    if (sAddText) sAddText.textContent = isAvailable ? 'Add To Cart' : 'Out of Stock';
  }
  if (stickyBuyBtn) {
    stickyBuyBtn.disabled = !isAvailable;
    const sBuyText = document.getElementById('stickyBarBuyNowText') || stickyBuyBtn.querySelector('span');
    if (sBuyText) sBuyText.textContent = isAvailable ? 'Buy Now' : 'Out of Stock';
  }
}

// Show mobile sticky bar only when visitor scrolls down past the original in-page action buttons
(function initStickyBarScrollTrigger() {
  const stickyBar = document.getElementById('stickyMobileBar');
  const mainActions = document.getElementById('mainProductActions') || document.getElementById('pdAddToCart');

  if (!stickyBar || !mainActions) return;

  function updateStickyBar() {
    const rect = mainActions.getBoundingClientRect();
    // When the bottom of the original action buttons is scrolled past the top of the viewport
    if (rect.bottom < 0) {
      stickyBar.classList.remove('translate-y-28', 'opacity-0', 'pointer-events-none');
      stickyBar.classList.add('translate-y-0', 'opacity-100', 'pointer-events-auto');
    } else {
      stickyBar.classList.add('translate-y-28', 'opacity-0', 'pointer-events-none');
      stickyBar.classList.remove('translate-y-0', 'opacity-100', 'pointer-events-auto');
    }
  }

  window.addEventListener('scroll', updateStickyBar, { passive: true });
  window.addEventListener('resize', updateStickyBar, { passive: true });

  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(() => {
      updateStickyBar();
    }, { threshold: [0, 1] });
    observer.observe(mainActions);
  }

  updateStickyBar();
})();

document.querySelectorAll('[data-variant-group] .variant-btn').forEach((b) => b.addEventListener('click', (e) => {
  if (b.disabled) {
    e.preventDefault();
    return;
  }
  const group = b.closest('[data-variant-group]');
  const wasSelected = b.classList.contains('is-selected');
  group.querySelectorAll('.variant-btn').forEach((x) => {
    x.classList.remove('is-selected', 'border-stone-950', 'bg-stone-950', 'text-white', 'shadow-xs', 'border-stone-900', 'bg-stone-900');
    x.classList.add('border-stone-200', 'bg-stone-50/60', 'text-stone-800');
  });
  const hintEl = group.querySelector('[data-selected-val-hint]');
  if (!wasSelected) {
    b.classList.add('is-selected', 'border-stone-950', 'bg-stone-950', 'text-white', 'shadow-xs');
    b.classList.remove('border-stone-200', 'bg-stone-50/60', 'text-stone-800');
    if (hintEl) hintEl.textContent = b.getAttribute('data-value');
  } else {
    if (hintEl) hintEl.textContent = '';
  }

  const pdpAlert = document.getElementById('pdpErrorAlert');
  if (pdpAlert) pdpAlert.classList.add('hidden');

  const clickedVal = b.getAttribute('data-value');
  syncPdpVariantStockAndPrice(wasSelected ? null : clickedVal);
}));

// Run initial sync on load
syncPdpVariantStockAndPrice();

// Customer Review Form Toggle & Interactive Star Rating Picker
const toggleReviewBtn = document.getElementById('toggleReviewFormBtn');
const closeReviewBtn = document.getElementById('closeReviewFormBtn');
const reviewDrawer = document.getElementById('reviewFormDrawer');

if (toggleReviewBtn && reviewDrawer) {
  toggleReviewBtn.addEventListener('click', () => {
    reviewDrawer.classList.toggle('hidden');
    if (!reviewDrawer.classList.contains('hidden')) {
      reviewDrawer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  });
}
if (closeReviewBtn && reviewDrawer) {
  closeReviewBtn.addEventListener('click', () => {
    reviewDrawer.classList.add('hidden');
  });
}

// Star Rating Interactive Picker
const starRatingContainer = document.getElementById('starRatingContainer');
const starRatingInput = document.getElementById('reviewRatingInput');
const starRatingLabel = document.getElementById('starRatingLabel');

if (starRatingContainer && starRatingInput) {
  const starBtns = Array.from(starRatingContainer.querySelectorAll('.star-rating-btn'));
  const labels = {
    1: '1.0 / 5.0 (Poor)',
    2: '2.0 / 5.0 (Fair)',
    3: '3.0 / 5.0 (Average)',
    4: '4.0 / 5.0 (Good)',
    5: '5.0 / 5.0 (Excellent)'
  };

  function renderStars(val) {
    starBtns.forEach((btn, idx) => {
      const starSvg = btn.querySelector('.star-svg');
      if (idx < val) {
        starSvg.classList.add('text-amber-400', 'fill-amber-400');
        starSvg.classList.remove('text-stone-200', 'fill-stone-200');
      } else {
        starSvg.classList.remove('text-amber-400', 'fill-amber-400');
        starSvg.classList.add('text-stone-200', 'fill-stone-200');
      }
    });
    if (starRatingLabel && labels[val]) {
      starRatingLabel.textContent = labels[val];
    }
  }

  starBtns.forEach(btn => {
    const val = parseInt(btn.dataset.starValue, 10);

    btn.addEventListener('mouseenter', () => {
      renderStars(val);
    });

    btn.addEventListener('click', () => {
      starRatingInput.value = val;
      renderStars(val);
    });
  });

  starRatingContainer.addEventListener('mouseleave', () => {
    const currentVal = parseInt(starRatingInput.value, 10) || 5;
    renderStars(currentVal);
  });
}

// PDP Description, Specs & Shipping Tab Switcher
const pdpTabBtns = document.querySelectorAll('[data-pdp-tab]');
const pdpTabPanes = document.querySelectorAll('.pdp-tab-pane');

if (pdpTabBtns.length > 0) {
  pdpTabBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.pdpTab;
      pdpTabBtns.forEach(b => {
        b.classList.remove('active', 'bg-white', 'text-stone-950', 'shadow-xs', 'font-extrabold');
        b.classList.add('text-stone-600', 'font-bold');
      });
      btn.classList.add('active', 'bg-white', 'text-stone-950', 'shadow-xs', 'font-extrabold');
      btn.classList.remove('text-stone-600', 'font-bold');

      pdpTabPanes.forEach(pane => pane.classList.add('hidden'));
      const paneName = 'pdpTabPane' + target.charAt(0).toUpperCase() + target.slice(1);
      const targetPane = document.getElementById(paneName);
      if (targetPane) {
        targetPane.classList.remove('hidden');
      }
    });
  });
}

// Product view for every tracking tag (GA4 view_item, Meta ViewContent, TikTok ViewContent)
window.vtTrack && window.vtTrack('view_item', {
  items: [{ item_id: @json((string) $product->id), item_name: @json($product->name), price: {{ (float) $product->price }}, quantity: 1 }]
});
</script>
@endpush
