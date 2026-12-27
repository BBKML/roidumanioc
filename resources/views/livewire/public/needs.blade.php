@php
    $hasFilters = $search !== '' || $zone !== '' || $product !== '';
@endphp
<div>

  <x-page-hero variant="search"
      :eyebrow="$marche['eyebrow'] ?? null"
      :title="filled($marche['needs_title'] ?? null) ? $marche['needs_title'] : __('site.market.needs')"
      :lead="$marche['needs_lead'] ?? null"
      :image="asset(data_get($marche, 'needs_image.src') ?: 'img/sol-billons.jpg')"
      :image-alt="data_get($marche, 'needs_image.alt', '')"
      :crumbs="[[__('site.nav.connect'), route('products.index')], [__('site.market.needs')]]">
    <x-slot:top><x-market-nav active="needs" /></x-slot:top>

    <div class="search-box" role="search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
      <input type="search" wire:model.live.debounce.400ms="search" placeholder="Rechercher un produit recherché…" aria-label="Rechercher un besoin">
      <select wire:model.live="zone" aria-label="Zone">
        <option value="">{{ __('site.market.all_zones') }}</option>
        @foreach ($zones as $z)
          <option value="{{ $z }}">{{ $z }}</option>
        @endforeach
      </select>
      <button type="button" onclick="this.parentElement.querySelector('input').focus()">{{ __('site.market.search') }}</button>
    </div>

    @if ($openCount > 0)
      <x-slot:stats>
        <div><b>{{ $openCount }}</b><span>Besoin{{ $openCount > 1 ? 's' : '' }} ouvert{{ $openCount > 1 ? 's' : '' }}</span></div>
        @if ($zonesCount > 0)
          <div><b>{{ $zonesCount }}</b><span>Zone{{ $zonesCount > 1 ? 's' : '' }} couverte{{ $zonesCount > 1 ? 's' : '' }}</span></div>
        @endif
      </x-slot:stats>
    @endif
  </x-page-hero>

  <x-custom-blocks page="besoins" placement="top" :reveal="false" />

<div class="mkt mkt-embedded mkt-site">

  <section class="mkt-section">
    <div class="mkt-wrap mkt-cols-8-4">

      <div>
        <x-adm.loading-note target="search, zone, product" />

        @if ($hasFilters)
          <div class="mkt-chips" style="margin-bottom:1rem">
            @if ($search !== '')
              <span class="mkt-chip on">« {{ $search }} » <button type="button" wire:click="$set('search', '')" aria-label="Retirer ce filtre" style="background:none;border:none;color:inherit;margin-left:.3rem;cursor:pointer">✕</button></span>
            @endif
            @if ($product !== '')
              <span class="mkt-chip on">{{ $product }} <button type="button" wire:click="$set('product', '')" aria-label="Retirer ce filtre" style="background:none;border:none;color:inherit;margin-left:.3rem;cursor:pointer">✕</button></span>
            @endif
            @if ($zone !== '')
              <span class="mkt-chip on">{{ $zone }} <button type="button" wire:click="$set('zone', '')" aria-label="Retirer ce filtre" style="background:none;border:none;color:inherit;margin-left:.3rem;cursor:pointer">✕</button></span>
            @endif
            <button type="button" class="mkt-btn ghost sm" wire:click="resetFilters">Réinitialiser</button>
          </div>
        @endif

        @if ($needs->isEmpty())
          <div class="mkt-card pad-lg mkt-empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            <p><b>Aucun besoin ne correspond à ces critères.</b></p>
            <p class="mkt-subtle">Essayez d'élargir votre recherche ou de retirer un filtre.</p>
          </div>
        @else
          <div class="mkt-grid">
            @foreach ($needs as $need)
              <article class="mkt-card pad" wire:key="need-{{ $need->id }}">
                <span class="mkt-badge info">{{ $need->frequency === 'recurrent' ? 'Besoin récurrent' : 'Besoin ponctuel' }}</span>
                <h3 style="font-size:.98rem;margin:.6rem 0 .3rem">{{ $need->product_wanted }}</h3>
                <p class="mkt-muted" style="font-size:.84rem">
                  {{ number_format((float) $need->quantity, 2, ',', ' ') }} {{ $need->unit->label() }}
                  · {{ $need->location }}
                </p>
                @if ($need->buyerProfile?->company_name)
                  <p class="mkt-muted" style="font-size:.82rem;margin-top:.3rem">{{ $need->buyerProfile->company_name }}</p>
                @endif
                @if ($need->wanted_date)
                  <p class="mkt-muted" style="font-size:.82rem;margin-top:.3rem">Souhaité pour le {{ $need->wanted_date->translatedFormat('d F Y') }}</p>
                @endif
                <div style="display:flex;align-items:center;justify-content:space-between;gap:.6rem;margin-top:1rem;padding-top:.8rem;border-top:1px solid var(--mkt-border)">
                  <b style="color:var(--mkt-p700)">{{ $need->budget_indicative ? number_format($need->budget_indicative, 0, ',', ' ').' FCFA' : 'Budget à convenir' }}</b>
                  <a href="{{ \App\Filament\Espace\Pages\RespondToNeed::getUrl(['need' => $need]) }}" class="mkt-btn sm">Répondre</a>
                </div>
              </article>
            @endforeach
          </div>

          {{ $needs->links('vendor.pagination.marketplace') }}
        @endif
      </div>

      <aside>
        <div class="mkt-filters">
          <div class="mkt-filter-group">
            <h4>Produit recherché</h4>
            <select wire:model.live="product" style="width:100%;padding:.5rem;border-radius:var(--mkt-r-md);border:1px solid var(--mkt-border-strong);font-family:inherit">
              <option value="">Tous les produits</option>
              @foreach ($products as $productName)
                <option value="{{ $productName }}">{{ $productName }}</option>
              @endforeach
            </select>
          </div>
          <button type="button" class="mkt-btn secondary sm block" wire:click="resetFilters">Réinitialiser tout</button>
        </div>

        <div class="mkt-card pad" style="margin-top:1.25rem;text-align:center">
          <h3 class="mkt-h2" style="font-size:1rem">Vous êtes producteur ?</h3>
          <p class="mkt-muted" style="font-size:.84rem;margin:.5rem 0 1rem">Répondez directement à ces besoins avec votre offre.</p>
          <a href="{{ \App\Filament\Espace\Pages\ProducerProfileSettings::getUrl() }}" class="mkt-btn block">Je suis producteur</a>
        </div>
      </aside>

    </div>
  </section>

</div>

<x-custom-blocks page="besoins" :reveal="false" />

</div>
