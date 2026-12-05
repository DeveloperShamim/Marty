@extends('layouts.storefront')

@php
  $title = 'Combo Deals';
  $metaDescription = 'Combo packs at a lower price than buying each item on its own.';
@endphp

@section('content')
<main class="max-w-7xl mx-auto px-3 sm:px-4 lg:px-6 py-5 sm:py-8" data-combos-page>
    <nav class="text-xs text-stone-500 mb-3" aria-label="Breadcrumb">
      <a href="{{ route('home') }}" class="hover:underline">Home</a> <span class="mx-1">/</span> <span class="text-stone-800">Combo Deals</span>
    </nav>
    <x-home-heading title="Combo Deals" />
    @if($combos->isEmpty())
      <p class="text-sm text-stone-600 py-10 text-center">No combo deals right now. Please check back soon.</p>
    @else
      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-4">
        @foreach($combos as $combo)
          <div class="grid min-w-0">@include('storefront.partials.combo-card', ['combo' => $combo])</div>
        @endforeach
      </div>
      <div class="mt-6">{{ $combos->links() }}</div>
    @endif
</main>
@endsection
