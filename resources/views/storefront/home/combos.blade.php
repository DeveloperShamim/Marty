{{-- Homepage section, included in the order set in Admin → Homepage → Sections (App\Support\HomeSections) --}}
{{-- EXCLUSIVE COMBO DEALS: products marked "Combo pack" in Admin → Products, in one sliding row --}}
@if(($comboDeals ?? collect())->isNotEmpty())
  <section class="mt-8 sm:mt-12" data-reveal data-home-combos>
    <div class="gb-combo-section">
      <x-home-heading :title="setting('home_combos_title', 'Exclusive Combo Deals')" :href="route('combos')" link-label="View All Combos" class="gb-combo-heading" />
      <div class="flex gap-2.5 sm:gap-4 overflow-x-auto snap-x snap-mandatory no-scrollbar scroll-smooth pb-1" data-auto-row>
        @foreach($comboDeals as $combo)
          <div class="prow-item gb-row5 w-[calc((100%-0.625rem)/2)] shrink-0 snap-start sm:w-[calc((100%-2rem)/3)] grid min-w-0">
            @include('storefront.partials.combo-card', ['combo' => $combo])
          </div>
        @endforeach
      </div>
    </div>
  </section>
@endif
