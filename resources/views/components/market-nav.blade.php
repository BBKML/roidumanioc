@props(['active'])
{{--
    Rubriques du Marché — Produits · Producteurs · Besoins des acheteurs · Boutique officielle —
    affichées en tête du bandeau de chacune des 4 pages, pour qu'elles se lisent comme UNE seule
    section du site (le lien « Marché » de l'en-tête reste allumé sur les quatre). Plus le bouton
    « Comment ça marche » et sa fenêtre (textes et étapes : CMS, section `marche` ; ouverture/
    fermeture : marketplace.js). `wire:ignore` : posé dans un composant Livewire (recherche en
    direct), ce bloc ne change jamais au re-rendu et ne doit pas perdre l'état ouvert de la fenêtre.
--}}
@php
    $marche = \App\Models\SiteContent::section('marche', []);
    $steps = collect($marche['steps'] ?? [])->filter(fn ($step) => filled($step['title'] ?? null))->values();
    $tabs = [
        'products' => [route('products.index'), __('site.market.products'), '<path d="M3 8l9-5 9 5v8l-9 5-9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>'],
        'producers' => [route('producers.index'), __('site.market.producers'), '<path d="M12 21V11"/><path d="M12 11c0-4 3-7 8-7 0 5-3 7-8 7z"/><path d="M12 14c0-3-2.5-5.5-7-5.5 0 4 2.5 5.5 7 5.5z"/>'],
        'needs' => [route('needs.index'), __('site.market.needs'), '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 10h6M9 14h4"/>'],
        'shop' => [route('marketplace.index'), __('site.market.shop'), '<path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>'],
    ];
@endphp
<div class="market-nav" wire:ignore>
  <nav class="market-tabs" aria-label="{{ __('site.market.tabs_label') }}">
    @foreach ($tabs as $key => [$url, $label, $icon])
      <a href="{{ $url }}" @if ($active === $key) aria-current="page" @endif>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
        <span>{{ $label }}</span>
      </a>
    @endforeach
  </nav>
  @if ($steps->isNotEmpty())
    <button type="button" class="market-how" data-how-open aria-haspopup="dialog" aria-controls="marketHowModal">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14M12 17.5h.01"/></svg>
      {{ __('site.market.how_it_works') }}
    </button>
  @endif
</div>

@if ($steps->isNotEmpty())
  <div class="how-modal" id="marketHowModal" wire:ignore aria-hidden="true">
    <div class="how-modal-panel" role="dialog" aria-modal="true" aria-labelledby="marketHowTitle">
      <div class="how-modal-head">
        <h2 id="marketHowTitle">{{ filled($marche['how_title'] ?? null) ? $marche['how_title'] : __('site.market.how_it_works') }}</h2>
        <button type="button" class="how-modal-close" data-how-close aria-label="{{ __('site.market.close') }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
      </div>
      <div class="how-modal-body">
        @if (filled($marche['how_lead'] ?? null))
          <p class="lead">{{ $marche['how_lead'] }}</p>
        @endif
        <x-market-steps :steps="$steps" />
      </div>
    </div>
  </div>
@endif
