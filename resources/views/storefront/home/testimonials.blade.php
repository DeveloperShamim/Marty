{{-- Homepage section, included in the order set in Admin → Homepage → Sections (App\Support\HomeSections) --}}
{{-- WHAT CUSTOMERS SAY: quotes written under Admin → Homepage → Sections, one sliding row of cards --}}
@php $testimonials = \App\Support\HomeSections::testimonials(); @endphp
@if(! empty($testimonials))
  <section class="mt-10 sm:mt-14" data-reveal data-home-testimonials aria-label="What customers say">
    <div class="flex gap-3 sm:gap-4 overflow-x-auto snap-x snap-mandatory no-scrollbar scroll-smooth -mx-3 px-3 sm:mx-0 sm:px-0 pb-1" data-auto-row>
      @foreach($testimonials as $t)
        @php $initials = collect(preg_split('/\s+/u', $t['name']))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''); @endphp
        <figure class="prow-item gb-quote shrink-0 snap-start">
          <blockquote>{{ $t['quote'] }}</blockquote>
          <div class="gb-quote-stars" aria-label="{{ $t['rating'] }} out of 5 stars">
            @for($i = 1; $i <= 5; $i++)
              <svg viewBox="0 0 20 20" class="{{ $i <= $t['rating'] ? 'on' : '' }}" aria-hidden="true"><path d="M9.05 2.93c.3-.92 1.6-.92 1.9 0l1.07 3.29a1 1 0 0 0 .95.69h3.46c.97 0 1.37 1.24.59 1.81l-2.8 2.03a1 1 0 0 0-.36 1.12l1.07 3.29c.3.92-.76 1.69-1.54 1.12l-2.8-2.03a1 1 0 0 0-1.18 0l-2.8 2.03c-.78.57-1.84-.2-1.54-1.12l1.07-3.29a1 1 0 0 0-.36-1.12L2.98 8.72c-.78-.57-.38-1.81.59-1.81h3.46a1 1 0 0 0 .95-.69l1.07-3.29Z"/></svg>
            @endfor
          </div>
          <figcaption>
            <span class="gb-quote-avatar" aria-hidden="true">{{ $initials }}</span>
            <span><strong>{{ $t['name'] }}</strong>@if($t['role'] !== '')<small>{{ $t['role'] }}</small>@endif</span>
          </figcaption>
        </figure>
      @endforeach
    </div>
  </section>
@endif
