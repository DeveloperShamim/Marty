{{-- Combo deal card: "Save 12.1%" and a "Combo Offer" label over the picture, name, combo price with the items' total
     struck through, and View Details. Used in Exclusive Combo Deals on the homepage and on /combos. --}}
@php $save = $combo->comboSavePercent(); @endphp
<article class="gb-combo-card">
  <a href="{{ route('product.show', $combo) }}" class="gb-combo-media">
    @if($save)
      <span class="gb-combo-save">Save {{ rtrim(rtrim(number_format($save, 1), '0'), '.') }}%</span>
    @endif
    <span class="gb-combo-label"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5"/></svg>Combo Offer</span>
    <img src="{{ $combo->imageUrl() }}" alt="{{ $combo->name }}" loading="lazy" decoding="async" />
  </a>
  <div class="gb-combo-body">
    <a href="{{ route('product.show', $combo) }}" class="gb-combo-name" title="{{ $combo->name }}">{{ $combo->name }}</a>
    <div class="gb-combo-price">
      <span class="gb-price-now">{{ money($combo->price) }}</span>
      @if($combo->on_sale)
        <del class="gb-price-was">{{ money($combo->regular_price) }}</del>
      @endif
    </div>
    <a href="{{ route('product.show', $combo) }}" class="gb-combo-btn">View Details</a>
  </div>
</article>
