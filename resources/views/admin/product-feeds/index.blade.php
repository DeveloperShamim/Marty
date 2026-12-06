@extends('layouts.admin')
@section('title', 'Facebook feeds')
@section('subtitle', 'Product lists for Facebook and Instagram carousel and catalog ads. Each feed has its own link for Meta Commerce Manager.')

@php
  $copyBtn = 'h-8 px-3 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-medium shrink-0 cursor-pointer';
@endphp

@section('content')
<div class="space-y-4 max-w-5xl" data-product-feeds>
  <form method="POST" action="{{ route('admin.product-feeds.store') }}" class="panel p-4 sm:p-5 flex flex-col sm:flex-row sm:items-end gap-3">
    @csrf
    <div class="flex-1 min-w-0">
      <label class="lbl" for="feedName">New feed</label>
      <input id="feedName" name="name" class="inp" placeholder="e.g. Eid offer, Best sellers, Honey" value="{{ old('name') }}" required maxlength="120">
      @error('name')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
    </div>
    <button type="submit" class="pill-btn pill-btn-dark justify-center">
      <span class="pill-ico"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span>
      Create feed
    </button>
  </form>

  <div class="card overflow-hidden">
    <ul class="divide-y divide-gray-100">
      {{-- The built-in feed with every published product --}}
      <li class="px-4 py-3 sm:px-5 flex flex-col md:flex-row md:items-center gap-3" data-feed-row="all">
        <div class="min-w-0 flex-1">
          <p class="text-[13px] font-semibold text-gray-900 flex items-center gap-2 flex-wrap">All products <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-gray-100 text-gray-600">Built in</span></p>
          <p class="text-xs text-gray-500 mt-0.5">{{ $allCount }} published {{ \Illuminate\Support\Str::plural('product', $allCount) }}, updated automatically</p>
          <input type="text" readonly value="{{ route('feed.facebook') }}" class="mt-1.5 w-full h-8 text-[11px] font-mono px-3 bg-gray-50 border border-gray-200 rounded-full" onclick="this.select()">
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
          <button type="button" class="{{ $copyBtn }}" onclick="feedCopy('{{ route('feed.facebook') }}', this)">Copy link</button>
          <a href="{{ route('feed.facebook') }}" target="_blank" rel="noopener" class="{{ $copyBtn }} inline-flex items-center">Open</a>
        </div>
      </li>
      @foreach($feeds as $feed)
        <li class="px-4 py-3 sm:px-5 flex flex-col md:flex-row md:items-center gap-3" data-feed-row="{{ $feed->slug }}">
          <div class="min-w-0 flex-1">
            <p class="text-[13px] font-semibold text-gray-900 flex items-center gap-2 flex-wrap">
              <span class="truncate">{{ $feed->name }}</span>
              @if($feed->is_active)
                <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-emerald-50 text-emerald-700">On</span>
              @else
                <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-gray-100 text-gray-600">Off</span>
              @endif
            </p>
            <p class="text-xs text-gray-500 mt-0.5">
              {{ $feed->items_count }} picked {{ \Illuminate\Support\Str::plural('product', $feed->items_count) }}@if(count((array) $feed->category_ids)) · plus {{ count((array) $feed->category_ids) }} {{ \Illuminate\Support\Str::plural('category', count((array) $feed->category_ids)) }}@endif @if($feed->in_stock_only) · in stock only @endif
            </p>
            <input type="text" readonly value="{{ $feed->url() }}" class="mt-1.5 w-full h-8 text-[11px] font-mono px-3 bg-gray-50 border border-gray-200 rounded-full" onclick="this.select()">
          </div>
          <div class="flex items-center gap-1.5 shrink-0 flex-wrap">
            <button type="button" class="{{ $copyBtn }}" onclick="feedCopy('{{ $feed->url() }}', this)">Copy link</button>
            <a href="{{ $feed->url() }}" target="_blank" rel="noopener" class="{{ $copyBtn }} inline-flex items-center">Open</a>
            <a href="{{ route('admin.product-feeds.edit', $feed) }}" class="h-8 px-3 rounded-full text-white text-xs font-semibold inline-flex items-center" style="background: var(--brand-dark);">Edit</a>
            <form method="POST" action="{{ route('admin.product-feeds.destroy', $feed) }}" onsubmit="return confirm('Delete this feed? Its link stops working, and Meta stops updating the products it added.')">
              @csrf @method('DELETE')
              <button class="h-8 px-3 rounded-full bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-medium cursor-pointer">Delete</button>
            </form>
          </div>
        </li>
      @endforeach
    </ul>
  </div>

  <div class="panel p-4 sm:p-5 text-xs text-gray-600 space-y-2">
    <p class="font-medium text-gray-800">How to use a feed in Meta</p>
    <ol class="list-decimal pl-4 space-y-1">
      <li>In <b>Commerce Manager</b> open your catalog, then <b>Data sources</b> → <b>Data feed</b> → <b>Scheduled feed</b>.</li>
      <li>Paste the <b>All products</b> link and set it to update <b>daily</b>. That one catalog holds every product.</li>
      <li>For a campaign, open <b>Catalog → Sets → Create set</b> and filter by <b>Custom label 0 contains</b> the feed's name (for example "Eid offer"). Choose that set in a carousel or catalog ad.</li>
      <li>Want a feed in a separate catalog instead? Paste that feed's own link as the data source of the other catalog.</li>
    </ol>
    <p class="text-gray-500">Product IDs match the Facebook Pixel, so retargeting ads know which products each person looked at. Prices always come from the shop.</p>
  </div>
</div>

<script>
  function feedCopy(text, btn) {
    navigator.clipboard.writeText(text).then(() => {
      const orig = btn.textContent;
      btn.textContent = 'Copied';
      setTimeout(() => { btn.textContent = orig; }, 1500);
    });
  }
</script>
@endsection
