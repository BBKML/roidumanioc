@php
    $img = fn ($path, $fallback = 'img/champ-manioc.jpg') => asset($path ?: $fallback);
@endphp
<x-public-layout :title="$section['title'] ?? 'Marketplace'" :description="$section['lead'] ?? null">

<main id="main">
<span id="top"></span>

{{-- Rubrique « Boutique officielle » du Marché : même bandeau (onglets, recherche) que les
     trois autres rubriques. Pas de Livewire ici — formulaire GET classique. --}}
<x-page-hero variant="search"
    :eyebrow="$section['eyebrow'] ?? null"
    :title="filled($section['title'] ?? null) ? $section['title'] : __('site.market.shop')"
    :lead="$section['lead'] ?? null"
    :image="asset(data_get($section, 'image.src') ?: 'img/boutique-distinctions.jpg')"
    :image-alt="data_get($section, 'image.alt', '')"
    :crumbs="[[__('site.nav.connect'), route('products.index')], [__('site.market.shop')]]">
  <x-slot:top><x-market-nav active="shop" /></x-slot:top>

  <form class="search-box" role="search" method="GET" action="{{ route('marketplace.index') }}">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
    <input type="search" name="q" value="{{ $search }}" placeholder="Rechercher une annonce, un produit…" aria-label="Rechercher">
    @if ($type !== '')
      <input type="hidden" name="type" value="{{ $type }}">
    @endif
    <button type="submit">{{ __('site.market.search') }}</button>
  </form>

  @if ($types->isNotEmpty())
    <div class="hero-chips" aria-label="Type d'annonce">
      <a href="{{ route('marketplace.index', array_filter(['q' => $search])) }}" class="{{ $type === '' ? 'on' : '' }}" @if ($type === '') aria-current="true" @endif>Tous</a>
      @foreach ($types as $typeOption)
        <a href="{{ route('marketplace.index', array_filter(['q' => $search, 'type' => $typeOption])) }}" class="{{ $type === $typeOption ? 'on' : '' }}" @if ($type === $typeOption) aria-current="true" @endif>{{ $typeOption }}</a>
      @endforeach
    </div>
  @endif
</x-page-hero>

<x-custom-blocks page="boutique" placement="top" />

<section class="section after-hero">
  <div class="wrap">
    <div class="catalog-results">
      <div class="catalog-results-head">
        <p class="catalog-count"><b>{{ $offers->count() }}</b> offre{{ $offers->count() > 1 ? 's' : '' }} trouvée{{ $offers->count() > 1 ? 's' : '' }}</p>
      </div>

      @if ($offers->isEmpty())
        <div class="empty-state">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8l9-5 9 5v8l-9 5-9-5z"/><path d="M3 8l9 5 9-5"/></svg>
          <p>Aucune offre disponible pour le moment.</p>
          <span>Producteurs et boutique officielle publient régulièrement de nouvelles offres.</span>
        </div>
      @else
        <div class="offers reveal stagger">
          @foreach ($offers as $offer)
            <article class="offer">
              <div class="ph"><img loading="lazy" decoding="async" src="{{ $offer['image'] }}" alt="{{ $offer['title'] }}"></div>
              <div class="ob">
                <span class="t">{{ $offer['label'] }}</span>
                <h4>{{ $offer['title'] }}</h4>
                <p class="loc">{{ $offer['location'] }}</p>
                <div class="ofoot">
                  <span class="p">{{ $offer['price'] }}</span>
                  <a href="{{ $offer['kind'] === 'listing' ? \App\Filament\Espace\Pages\ListingCheckout::getUrl(['listing' => $offer['id']]) : \App\Filament\Espace\Pages\ShopCheckout::getUrl(['product' => $offer['id']]) }}" class="btn sm">{{ __('site.marketplace.order_button') }}</a>
                </div>
              </div>
            </article>
          @endforeach
        </div>
      @endif
    </div>
  </div>
</section>

<x-custom-blocks page="boutique" />

</main>

</x-public-layout>
