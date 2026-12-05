@extends('layouts.admin')
@section('title', 'Homepage sections')
@section('subtitle', 'Choose which sections your homepage shows and in what order.')

@section('page-actions')
  <a href="{{ route('home') }}" target="_blank" class="pill-btn">
    View store
    <span class="pill-ico"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg></span>
  </a>
@endsection

@section('content')
<div class="space-y-4 max-w-3xl">
  <form method="POST" action="{{ route('admin.home-sections.update') }}" class="panel p-4 sm:p-5 flex flex-col gap-4" id="hsForm">
    @csrf @method('PUT')

    <div>
      <h2 class="text-[15px] font-semibold text-gray-900">Sections</h2>
      <p class="text-xs text-gray-500 mt-0.5">Drag <span class="hidden sm:inline">the dots</span><span class="sm:hidden">or use the arrows</span> to change the order. Switch a section off to hide it. The hero banner always comes first. A section with nothing to show (for example, no coupons) hides itself.</p>
    </div>
    @error('order')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror

    <div class="rounded-2xl bg-gray-50 px-3.5 py-3 flex items-center gap-3">
      <span class="h-8 w-8 shrink-0 rounded-lg bg-white ring-1 ring-gray-200 grid place-items-center text-gray-400" aria-hidden="true">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><path d="m2 15 5-4 4 3 4-5 7 6"/></svg>
      </span>
      <span class="min-w-0 flex-1">
        <span class="block text-[13px] font-medium text-gray-900">Hero banner</span>
        <span class="block text-[11px] text-gray-500">Always at the top. Edit it in <a href="{{ route('admin.banners.index') }}" class="underline">Hero banners</a>.</span>
      </span>
    </div>

    <ol id="hsList" class="space-y-2">
      @foreach($sections as $s)
        <li class="rounded-2xl ring-1 ring-gray-200 bg-white px-3 py-2.5 flex items-center gap-2.5 {{ $s['on'] ? '' : 'opacity-60' }}" data-key="{{ $s['key'] }}" @if($s['fixed']) data-fixed @endif>
          <input type="hidden" name="order[]" value="{{ $s['key'] }}">
          @if($s['fixed'])
            <span class="h-8 w-6 shrink-0" aria-hidden="true"></span>
          @else
            <span class="hs-handle hidden sm:grid h-8 w-6 shrink-0 place-items-center text-gray-400 cursor-grab" title="Drag to move" aria-hidden="true">
              <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>
            </span>
          @endif
          <span class="min-w-0 flex-1">
            <span class="block text-[13px] font-medium text-gray-900">{{ $s['name'] }}</span>
            <span class="block text-[11px] text-gray-500 leading-snug">{{ $s['hint'] }}{{ $s['fixed'] ? ' · stays under the banner' : '' }}</span>
          </span>
          @unless($s['fixed'])
            <span class="flex items-center gap-1 shrink-0">
              <button type="button" class="hs-up h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500" aria-label="Move {{ $s['name'] }} up">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="m18 15-6-6-6 6"/></svg>
              </button>
              <button type="button" class="hs-down h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500" aria-label="Move {{ $s['name'] }} down">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
              </button>
            </span>
          @endunless
          <label class="shrink-0 inline-flex cursor-pointer" title="Show on homepage">
            <input type="checkbox" name="on[]" value="{{ $s['key'] }}" class="peer sr-only hs-on" @checked($s['on'])>
            <span class="relative h-6 w-10 rounded-full bg-gray-200 transition-colors peer-checked:bg-gray-900 after:absolute after:top-0.5 after:left-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:after:translate-x-4"></span>
            <span class="sr-only">Show {{ $s['name'] }}</span>
          </label>
        </li>
      @endforeach
    </ol>

    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
      <button type="submit" name="reset" value="1" class="h-9 px-3.5 rounded-full text-[13px] font-medium text-gray-600 hover:bg-gray-100" onclick="return confirm('Show every section in the default order?')">Reset to default</button>
      <button type="submit" class="h-10 px-5 rounded-full text-[13px] font-semibold text-white" style="background: var(--brand-dark);">Save sections</button>
    </div>
  </form>

  {{-- Titles above the Brands and Customer reviews sections (used to live in Store settings). --}}
  <form method="POST" action="{{ route('admin.home-sections.titles') }}" class="panel p-4 sm:p-5 flex flex-col gap-4" id="hsTitles">
    @csrf @method('PUT')
    <div>
      <h2 class="text-[15px] font-semibold text-gray-900">Section titles</h2>
      <p class="text-xs text-gray-500 mt-0.5">The heading and line under it for the Brands and Customer reviews sections.</p>
    </div>
    @foreach([
      ['Brands', 'home_featured_brands', 'Featured Brands', 'Shop authentic products directly from leading brands'],
      ['Customer reviews', 'home_reviews', 'Customer Feedback', 'What our happy customers say about our authentic products and service'],
    ] as [$name, $prefix, $title, $subtitle])
      <fieldset class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <legend class="text-[13px] font-medium text-gray-900 mb-2">{{ $name }}</legend>
        <div>
          <label class="lbl" for="{{ $prefix }}_title">Title</label>
          <input id="{{ $prefix }}_title" name="{{ $prefix }}_title" class="inp text-[13px]" maxlength="80" value="{{ old($prefix.'_title', $titles[$prefix.'_title'] ?: $title) }}" placeholder="{{ $title }}">
          @error($prefix.'_title')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
          <label class="lbl" for="{{ $prefix }}_subtitle">Subtitle</label>
          <input id="{{ $prefix }}_subtitle" name="{{ $prefix }}_subtitle" class="inp text-[13px]" maxlength="200" value="{{ old($prefix.'_subtitle', $titles[$prefix.'_subtitle'] ?: $subtitle) }}" placeholder="{{ $subtitle }}">
          @error($prefix.'_subtitle')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
        </div>
      </fieldset>
    @endforeach
    <div class="flex justify-end">
      <button type="submit" class="h-10 px-5 rounded-full text-[13px] font-semibold text-white" style="background: var(--brand-dark);">Save titles</button>
    </div>
  </form>

  {{-- Customer quotes for the "What customers say" section --}}
  @php $tRows = old('testimonials', $testimonials ?: [['quote' => '', 'name' => '', 'role' => '', 'rating' => 5]]); @endphp
  <form method="POST" action="{{ route('admin.home-sections.testimonials') }}" class="panel p-4 sm:p-5 flex flex-col gap-4" id="hsTestimonials">
    @csrf @method('PUT')
    <div>
      <h2 class="text-[15px] font-semibold text-gray-900">What customers say</h2>
      <p class="text-xs text-gray-500 mt-0.5">Quotes from real customers, shown as sliding cards near the bottom of the homepage. A quote needs a name; leave a row empty to remove it.</p>
    </div>
    <div class="flex flex-col gap-3" data-t-rows>
      @foreach($tRows as $i => $t)
        <fieldset class="flex flex-col gap-2 border border-gray-100 rounded-xl p-3" data-t-row>
          <textarea name="testimonials[{{ $i }}][quote]" rows="2" maxlength="600" class="inp text-[13px]" placeholder="What the customer said" aria-label="Quote">{{ $t['quote'] ?? '' }}</textarea>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 items-center">
          <input name="testimonials[{{ $i }}][name]" maxlength="80" class="inp text-[13px]" value="{{ $t['name'] ?? '' }}" placeholder="Name" aria-label="Name">
          <input name="testimonials[{{ $i }}][role]" maxlength="80" class="inp text-[13px]" value="{{ $t['role'] ?? '' }}" placeholder="Job, e.g. Teacher" aria-label="Job">
          <select name="testimonials[{{ $i }}][rating]" class="inp text-[13px]" aria-label="Stars">
            @for($s = 5; $s >= 1; $s--)<option value="{{ $s }}" @selected((int) ($t['rating'] ?? 5) === $s)>{{ $s }} ★</option>@endfor
          </select>
          <button type="button" class="h-10 px-3 rounded-full text-[13px] text-gray-500 hover:text-rose-600" data-t-remove aria-label="Remove this quote">&times; Remove</button>
          </div>
        </fieldset>
      @endforeach
    </div>
    <div class="flex items-center justify-between gap-3">
      <button type="button" class="text-[13px] font-semibold text-brand-700 hover:underline" data-t-add>+ Add a quote</button>
      <button type="submit" class="h-10 px-5 rounded-full text-[13px] font-semibold text-white" style="background: var(--brand-dark);">Save quotes</button>
    </div>
  </form>
</div>
@endsection

@push('scripts')
<script src="{{ asset('theme/vendor/sortable/Sortable.min.js') }}"></script>
<script>
(function () {
  const box = document.getElementById('hsTestimonials');
  if (!box) return;
  const rows = box.querySelector('[data-t-rows]');
  const clear = (row) => row.querySelectorAll('input, textarea').forEach((el) => (el.value = ''));
  box.querySelector('[data-t-add]').addEventListener('click', () => {
    const row = rows.querySelector('[data-t-row]').cloneNode(true);
    const n = Date.now();
    row.querySelectorAll('[name]').forEach((el) => (el.name = el.name.replace(/testimonials\[[^\]]+\]/, 'testimonials[' + n + ']')));
    clear(row);
    row.querySelector('select').value = '5';
    rows.appendChild(row);
    row.querySelector('textarea').focus();
  });
  rows.addEventListener('click', (e) => {
    if (!e.target.closest('[data-t-remove]')) return;
    const row = e.target.closest('[data-t-row]');
    if (rows.querySelectorAll('[data-t-row]').length > 1) row.remove(); else clear(row);
  });
})();
</script>
<script>
(function () {
  const list = document.getElementById('hsList');
  if (!list) return;
  const movable = () => [...list.querySelectorAll('li:not([data-fixed])')];

  list.addEventListener('click', (e) => {
    const up = e.target.closest('.hs-up'), down = e.target.closest('.hs-down');
    if (!up && !down) return;
    const li = e.target.closest('li');
    const items = movable(), i = items.indexOf(li);
    if (up && i > 0) items[i - 1].before(li);
    if (down && i < items.length - 1) items[i + 1].after(li);
    li.querySelector(up ? '.hs-up' : '.hs-down').focus();
  });

  list.addEventListener('change', (e) => {
    if (e.target.classList.contains('hs-on')) e.target.closest('li').classList.toggle('opacity-60', !e.target.checked);
  });

  if (window.Sortable) {
    Sortable.create(list, { handle: '.hs-handle', animation: 150, filter: '[data-fixed]', onMove: (ev) => !ev.related.hasAttribute('data-fixed') });
  }
})();
</script>
@endpush
