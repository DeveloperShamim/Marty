{{-- Homepage section, included in the order set in Admin → Homepage → Sections (App\Support\HomeSections) --}}
{{-- 9. JUST FOR YOU: near the end (only vouchers follow), picked from what's in the cart and what hasn't been shown above --}}
@if(($justForYou ?? collect())->isNotEmpty())
  <section class="mt-10 sm:mt-14" data-reveal data-just-for-you>
    <x-home-heading title="Just For You" />
    <div class="pgrid gb-grid5 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2.5 sm:gap-4" data-jfy-grid data-ids="{{ $justForYou->pluck('id')->implode(',') }}">
      @foreach($justForYou as $product)
        <div class="grid min-w-0">
          @include('storefront.partials.product-card', ['product' => $product])
        </div>
      @endforeach
    </div>
    {{-- "Load more", as on ghorerbazar.com: adds the next products right here (opens the shop if scripts are off) --}}
    <div class="mt-5 sm:mt-6 flex justify-center">
      <a href="{{ route('shop') }}" class="gb-load-more" data-jfy-more data-url="{{ route('home.load-more', ['section' => 'just_for_you']) }}">Load more</a>
    </div>
  </section>
@endif
