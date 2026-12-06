@extends('layouts.admin')
@section('title', 'Edit Facebook feed')
@section('subtitle', $feed->name)

@section('page-actions')
  <a href="{{ route('admin.product-feeds.index') }}" class="pill-btn">All feeds</a>
  <a href="{{ $feed->url() }}" target="_blank" rel="noopener" class="pill-btn">Open feed</a>
@endsection

@php
  $switch = 'relative h-6 w-10 shrink-0 rounded-full bg-gray-200 transition-colors peer-checked:bg-gray-900 after:absolute after:top-0.5 after:left-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:after:translate-x-4';
  $pickedCats = array_map('intval', (array) $feed->category_ids);
  // Picked products first, in their saved order, then the rest by name
  $sorted = $products->sortBy(fn ($p) => isset($items[$p->id]) ? [0, $items[$p->id]->position, ''] : [$feed->includes($p, $items) ? 1 : 2, 0, mb_strtolower($p->name)])->values();
  $pickedCount = $products->filter(fn ($p) => $feed->includes($p, $items))->count();
@endphp

@section('content')
<form method="POST" action="{{ route('admin.product-feeds.update', $feed) }}" class="grid lg:grid-cols-3 gap-4 items-start" data-feed-edit>
  @csrf @method('PUT')

  <div class="lg:col-span-2 space-y-4">
    <section class="panel p-4 sm:p-5 space-y-3">
      <div class="flex items-center justify-between gap-3">
        <h2 class="text-[15px] font-semibold text-gray-900">Products</h2>
        <span class="text-xs text-gray-500"><span id="feedPickedCount">{{ $pickedCount }}</span> picked</span>
      </div>
      <div class="flex flex-col sm:flex-row gap-2">
        <input type="search" id="feedSearch" class="inp flex-1" placeholder="Search products" autocomplete="off">
        <label class="inline-flex items-center gap-2 text-xs text-gray-700 shrink-0 cursor-pointer"><input type="checkbox" id="feedOnlyPicked" class="rounded"> Show picked only</label>
      </div>
      <p class="text-[11px] text-gray-500">Tick the products for this feed. Ticking a category on the right ticks all its products here, and you can untick any of them. "Ad title" is optional: it replaces the product name in the ad only. Prices always come from the shop, because Meta rejects products whose price differs from the product page.</p>
      <ul class="divide-y divide-gray-100 max-h-[60vh] overflow-y-auto -mx-1 px-1" id="feedProducts">
        @foreach($sorted as $p)
          @php $item = $items[$p->id] ?? null; @endphp
          <li class="py-2 flex items-center gap-3" data-feed-product data-category="{{ $p->category_id }}" data-name="{{ mb_strtolower($p->name . ' ' . ($p->sku ?? '') . ' ' . ($p->category?->name ?? '')) }}">
            <input type="checkbox" name="product_ids[]" value="{{ $p->id }}" class="rounded shrink-0" @checked($feed->includes($p, $items)) onchange="feedCount()" aria-label="Include {{ $p->name }}">
            <img src="{{ $p->imageUrl() }}" alt="" class="h-10 w-10 shrink-0 rounded-lg object-cover bg-gray-100" loading="lazy">
            <div class="min-w-0 flex-1">
              <p class="text-[13px] font-medium text-gray-900 truncate">{{ $p->name }}</p>
              <p class="text-[11px] text-gray-500 truncate">{{ money($p->price) }}{{ $p->category ? ' · ' . $p->category->name : '' }}{{ $p->is_published ? '' : ' · hidden in shop, left out of the feed' }}{{ $p->isOutOfStock() ? ' · out of stock' : '' }}</p>
            </div>
            <input type="text" name="titles[{{ $p->id }}]" value="{{ $item?->custom_title }}" maxlength="150" placeholder="Ad title (optional)" class="hidden sm:block w-48 h-8 text-xs px-3 bg-white border border-gray-200 rounded-full">
          </li>
        @endforeach
      </ul>
    </section>
  </div>

  <div class="space-y-4 lg:sticky lg:top-24">
    <section class="panel p-4 sm:p-5 space-y-4">
      <div>
        <label class="lbl" for="feedNameInput">Feed name</label>
        <input id="feedNameInput" name="name" class="inp" value="{{ old('name', $feed->name) }}" required maxlength="120">
        <p class="text-[11px] text-gray-500 mt-1">Also used as "Custom label 0" in the All products feed, for product sets.</p>
      </div>
      <label class="flex items-center justify-between gap-3 cursor-pointer">
        <span class="text-[13px] text-gray-800">Feed is on</span>
        <input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="peer sr-only" @checked($feed->is_active)><span class="{{ $switch }}"></span>
      </label>
      <label class="flex items-center justify-between gap-3 cursor-pointer">
        <span class="text-[13px] text-gray-800">In-stock products only</span>
        <input type="hidden" name="in_stock_only" value="0"><input type="checkbox" name="in_stock_only" value="1" class="peer sr-only" @checked($feed->in_stock_only)><span class="{{ $switch }}"></span>
      </label>
      <div>
        <p class="lbl">Also include whole categories</p>
        <div class="max-h-40 overflow-y-auto space-y-1">
          @foreach($categories as $c)
            <label class="flex items-center gap-2 text-[13px] text-gray-700 cursor-pointer"><input type="checkbox" name="category_ids[]" value="{{ $c->id }}" class="rounded" onchange="feedCategory(this)" @checked(in_array($c->id, $pickedCats, true))> {{ $c->name }}</label>
          @endforeach
        </div>
        <p class="text-[11px] text-gray-500 mt-1">Ticks all of the category's products in the list, so you can untick some. Products you add to these categories later join the feed by themselves; the ones you untick stay out.</p>
      </div>
      <button type="submit" class="pill-btn pill-btn-dark w-full justify-center">Save feed</button>
    </section>

    <section class="panel p-4 sm:p-5 space-y-2 text-xs text-gray-600">
      <p class="font-medium text-gray-800">Feed link</p>
      <div class="flex items-center gap-2">
        <input type="text" readonly value="{{ $feed->url() }}" class="flex-1 min-w-0 h-8 text-[11px] font-mono px-3 bg-gray-50 border border-gray-200 rounded-full" onclick="this.select()">
        <button type="button" class="h-8 px-3 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-medium shrink-0 cursor-pointer" onclick="navigator.clipboard.writeText(this.previousElementSibling.value).then(() => { this.textContent = 'Copied'; setTimeout(() => this.textContent = 'Copy', 1500); })">Copy</button>
      </div>
      <p>{{ $included }} {{ \Illuminate\Support\Str::plural('product', $included) }} in the feed now{{ $feed->is_active ? '' : ' (the feed is off, so its link shows nothing)' }}.</p>
    </section>
  </div>
</form>

<script>
  (function () {
    const rows = Array.from(document.querySelectorAll('[data-feed-product]'));
    const search = document.getElementById('feedSearch');
    const onlyPicked = document.getElementById('feedOnlyPicked');
    function filter() {
      const q = search.value.trim().toLowerCase();
      rows.forEach(function (row) {
        const picked = row.querySelector('input[type=checkbox]').checked;
        row.hidden = (q !== '' && !row.dataset.name.includes(q)) || (onlyPicked.checked && !picked);
      });
    }
    // A category ticks or unticks all of its products in the list; each can still be changed by hand
    window.feedCategory = function (box) {
      rows.forEach(function (row) {
        if (row.dataset.category === box.value) row.querySelector('input[type=checkbox]').checked = box.checked;
      });
      feedCount();
      filter();
    };
    window.feedCount = function () {
      document.getElementById('feedPickedCount').textContent = rows.filter(r => r.querySelector('input[type=checkbox]').checked).length;
    };
    search.addEventListener('input', filter);
    onlyPicked.addEventListener('change', filter);
  })();
</script>
@endsection
