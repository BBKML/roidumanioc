@php
    $hasFilters = $search !== '' || $zone !== '' || $product !== '';
@endphp
<div class="mkt mkt-page">

  <section class="mkt-hero">
    <div class="mkt-wrap">
      <p class="mkt-eyebrow" style="color:var(--mkt-p200)">Marketplace B2B</p>
      <h1>{{ $section['title'] ?? 'Ce que les acheteurs recherchent' }}</h1>
      <p class="mkt-muted" style="margin-top:.5rem">{{ $section['lead'] ?? "Producteurs, ces besoins sont peut-être les vôtres à combler. Aucune coordonnée personnelle n'est affichée." }}</p>

      @if ($openCount > 0 || $zonesCount > 0)
        <div class="mkt-hero-stats">
          @if ($openCount > 0)
            <div><b>{{ $openCount }}</b><span>Besoin{{ $openCount > 1 ? 's' : '' }} ouvert{{ $openCount > 1 ? 's' : '' }}</span></div>
          @endif
          @if ($zonesCount > 0)
            <div><b>{{ $zonesCount }}</b><span>Zone{{ $zonesCount > 1 ? 's' : '' }} couverte{{ $zonesCount > 1 ? 's' : '' }}</span></div>
          @endif
        </div>
      @endif

      <div class="mkt-search-bar" style="margin-top:1.5rem">
        <input type="text" wire:model.live.debounce.400ms="search" placeholder="Rechercher un produit recherché…" aria-label="Rechercher un besoin">
        <select wire:model.live="zone" aria-label="Zone">
          <option value="">Toutes zones</option>
          @foreach ($zones as $z)
            <option value="{{ $z }}">{{ $z }}</option>
          @endforeach
        </select>
        <button type="button" class="mkt-btn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          Rechercher
        </button>
      </div>
    </div>
  </section>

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
          <a href="{{ route('products.index') }}" wire:navigate class="mkt-btn block">Voir le catalogue produits</a>
        </div>
      </aside>

    </div>
  </section>

</div>
