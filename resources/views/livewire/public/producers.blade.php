@php
    $hasFilters = $search !== '' || $zone !== '' || $product !== '' || $activityType !== '' || $verifiedOnly || $availableNow || $minRating !== '';
@endphp
<div>

  <x-page-hero variant="search"
      :eyebrow="$marche['eyebrow'] ?? null"
      :title="filled($marche['producers_title'] ?? null) ? $marche['producers_title'] : __('site.market.producers')"
      :lead="$marche['producers_lead'] ?? null"
      :image="asset(data_get($marche, 'producers_image.src') ?: 'img/champ-manioc.jpg')"
      :image-alt="data_get($marche, 'producers_image.alt', '')"
      :crumbs="[[__('site.nav.connect'), route('products.index')], [__('site.market.producers')]]">
    <x-slot:top><x-market-nav active="producers" /></x-slot:top>

    <div class="search-box" role="search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
      <input type="search" wire:model.live.debounce.400ms="search" placeholder="Rechercher un producteur, un produit…" aria-label="Rechercher un producteur">
      <select wire:model.live="zone" aria-label="Zone">
        <option value="">{{ __('site.market.all_zones') }}</option>
        @foreach ($zones as $z)
          <option value="{{ $z }}">{{ $z }}</option>
        @endforeach
      </select>
      <button type="button" onclick="this.parentElement.querySelector('input').focus()">{{ __('site.market.search') }}</button>
    </div>

    <div class="hero-chips">
      <button type="button" class="{{ $activityType === '' ? 'on' : '' }}" aria-pressed="{{ $activityType === '' ? 'true' : 'false' }}" wire:click="$set('activityType', '')">Tous</button>
      @foreach ($activityTypes as $type)
        <button type="button" class="{{ $activityType === $type->value ? 'on' : '' }}" aria-pressed="{{ $activityType === $type->value ? 'true' : 'false' }}" wire:click="$set('activityType', '{{ $type->value }}')">{{ $type->label() }}</button>
      @endforeach
      <button type="button" class="{{ $verifiedOnly ? 'on' : '' }}" aria-pressed="{{ $verifiedOnly ? 'true' : 'false' }}" wire:click="$set('verifiedOnly', {{ $verifiedOnly ? 'false' : 'true' }})">Producteur vérifié uniquement</button>
      <button type="button" class="{{ $availableNow ? 'on' : '' }}" aria-pressed="{{ $availableNow ? 'true' : 'false' }}" wire:click="$set('availableNow', {{ $availableNow ? 'false' : 'true' }})">Disponible maintenant</button>
    </div>

    @if ($producersTotal > 0)
      <x-slot:stats>
        <div><b>{{ $producersTotal }}</b><span>Producteur{{ $producersTotal > 1 ? 's' : '' }} avec des offres</span></div>
        @if ($verifiedTotal > 0)
          <div><b>{{ $verifiedTotal }}</b><span>Vérifié{{ $verifiedTotal > 1 ? 's' : '' }} par l'équipe</span></div>
        @endif
        @if ($zones->count() > 0)
          <div><b>{{ $zones->count() }}</b><span>Zone{{ $zones->count() > 1 ? 's' : '' }} couverte{{ $zones->count() > 1 ? 's' : '' }}</span></div>
        @endif
      </x-slot:stats>
    @endif
  </x-page-hero>

  <x-custom-blocks page="producteurs" placement="top" :reveal="false" />

<div class="mkt mkt-embedded mkt-site">

  <section class="mkt-section">
    <div class="mkt-wrap mkt-cols-8-4">

      <div>
        <x-adm.loading-note target="search, zone, product, activityType, verifiedOnly, availableNow, minRating" />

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
            @if ($minRating !== '')
              <span class="mkt-chip on">{{ str_replace('.', ',', $minRating) }}★ et plus <button type="button" wire:click="$set('minRating', '')" aria-label="Retirer ce filtre" style="background:none;border:none;color:inherit;margin-left:.3rem;cursor:pointer">✕</button></span>
            @endif
            <button type="button" class="mkt-btn ghost sm" wire:click="resetFilters">Réinitialiser</button>
          </div>
        @endif

        @if ($producers->isEmpty())
          <div class="mkt-card pad-lg mkt-empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            <p><b>Aucun producteur ne correspond à ces critères.</b></p>
            <p class="mkt-subtle">Essayez d'élargir votre recherche ou de retirer un filtre.</p>
          </div>
        @else
          <div class="mkt-grid">
            @foreach ($producers as $producer)
              @php $isFavorite = in_array($producer->id, $favoriteIds, true); @endphp
              <article class="mkt-supplier-card" wire:key="producer-{{ $producer->id }}">
                <div class="mkt-supplier-top">
                  <div class="mkt-avatar">
                    @if ($producer->logo_path)
                      <img src="{{ asset('storage/'.$producer->logo_path) }}" alt="">
                    @else
                      {{ \Illuminate\Support\Str::substr($producer->business_name, 0, 2) }}
                    @endif
                  </div>
                  <div style="flex:1;min-width:0">
                    <a href="{{ route('producers.show', $producer) }}" style="font-weight:700;font-size:.95rem">{{ $producer->business_name }}</a>
                    <p class="mkt-muted" style="font-size:.78rem">{{ $producer->activity_type->label() }} · {{ $producer->zone }}</p>
                  </div>
                  @auth
                    <form method="POST" action="{{ route('producers.favorite.toggle', $producer) }}">
                      @csrf
                      <button type="submit" class="mkt-btn {{ $isFavorite ? 'is-fav' : 'ghost' }} sm" title="{{ $isFavorite ? 'Retirer des favoris' : 'Ajouter aux favoris' }}" style="padding:.4rem">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="{{ $isFavorite ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-4.35-9.5-8.5C1 9 2.5 5.5 6 5c2-.3 3.7.8 6 3 2.3-2.2 4-3.3 6-3 3.5.5 5 4 3.5 7.5C19 16.65 12 21 12 21z"/></svg>
                      </button>
                    </form>
                  @else
                    <a href="{{ route('login') }}" class="mkt-btn ghost sm" style="padding:.4rem" title="Connectez-vous pour ajouter aux favoris">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-4.35-9.5-8.5C1 9 2.5 5.5 6 5c2-.3 3.7.8 6 3 2.3-2.2 4-3.3 6-3 3.5.5 5 4 3.5 7.5C19 16.65 12 21 12 21z"/></svg>
                    </a>
                  @endauth
                </div>

                @if ($producer->isVerified())
                  <span class="mkt-badge success" style="margin-bottom:.6rem">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
                    Vérifié
                  </span>
                @endif

                <div style="display:flex;align-items:center;gap:.4rem;margin-bottom:.7rem">
                  <svg width="13" height="13" viewBox="0 0 20 20" fill="var(--mkt-warning)"><path d="M10 1l2.7 6 6.6.6-5 4.4 1.5 6.5L10 15l-5.8 3.5 1.5-6.5-5-4.4 6.6-.6z"/></svg>
                  <span class="mkt-subtle">
                    @if ($producer->reviews_count > 0)
                      {{ number_format((float) $producer->avg_rating, 1, ',', ' ') }}/5 ({{ $producer->reviews_count }})
                    @else
                      Pas encore d'évaluation
                    @endif
                  </span>
                </div>

                @php $singleOffer = $producer->cropOffers->count() === 1 ? $producer->cropOffers->first() : null; @endphp
                @if ($producer->cropOffers->isNotEmpty())
                  <div style="display:flex;flex-direction:column;gap:.3rem;margin-bottom:.8rem">
                    @foreach ($producer->cropOffers as $offer)
                      <p style="font-size:.82rem;margin:0">
                        <b>{{ $offer->product_name }}</b>
                        <span class="mkt-muted">
                          — {{ number_format((float) $offer->quantity, 2, ',', ' ') }} {{ $offer->unit->label() }} disponible
                          @if (! $singleOffer)
                            · {{ $offer->price_indicative ? number_format($offer->price_indicative, 0, ',', ' ').' FCFA' : 'prix à négocier' }}
                          @endif
                        </span>
                      </p>
                    @endforeach
                  </div>
                @endif

                <div style="display:flex;align-items:center;justify-content:space-between;gap:.6rem;padding-top:.8rem;border-top:1px solid var(--mkt-border)">
                  @if ($singleOffer)
                    <b style="color:var(--mkt-p700)">{{ $singleOffer->price_indicative ? number_format($singleOffer->price_indicative, 0, ',', ' ').' FCFA' : 'Prix à négocier' }}</b>
                    <a href="{{ \App\Filament\Espace\Pages\ContactOffer::getUrl(['offer' => $singleOffer]) }}" class="mkt-btn sm">{{ __('site.market.order_button') }}</a>
                  @else
                    <span class="mkt-muted" style="font-size:.82rem">{{ $producer->cropOffers->count() }} offres publiées</span>
                    <a href="{{ route('producers.show', $producer) }}" class="mkt-btn secondary sm">Voir les offres</a>
                  @endif
                </div>
              </article>
            @endforeach
          </div>

          {{ $producers->links('vendor.pagination.marketplace') }}
        @endif
      </div>

      <aside>
        <button type="button" id="mktFiltersToggle" wire:ignore.self class="mkt-btn secondary sm block mkt-filters-toggle" aria-controls="mktFiltersPanel" aria-expanded="false">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="6" x2="20" y2="6"/><circle cx="9" cy="6" r="2" fill="currentColor" stroke="none"/><line x1="4" y1="12" x2="20" y2="12"/><circle cx="15" cy="12" r="2" fill="currentColor" stroke="none"/><line x1="4" y1="18" x2="20" y2="18"/><circle cx="11" cy="18" r="2" fill="currentColor" stroke="none"/></svg>
          Filtres
        </button>
        <div class="mkt-filters" id="mktFiltersPanel" wire:ignore.self>
          <div class="mkt-filter-group">
            <h4>Produit disponible</h4>
            <select wire:model.live="product" style="width:100%;padding:.5rem;border-radius:var(--mkt-r-md);border:1px solid var(--mkt-border-strong);font-family:inherit">
              <option value="">Tous les produits</option>
              @foreach ($products as $productName)
                <option value="{{ $productName }}">{{ $productName }}</option>
              @endforeach
            </select>
          </div>
          <div class="mkt-filter-group">
            <h4>Note minimale</h4>
            <select wire:model.live="minRating" style="width:100%;padding:.5rem;border-radius:var(--mkt-r-md);border:1px solid var(--mkt-border-strong);font-family:inherit">
              <option value="">Toutes les notes</option>
              <option value="4.5">4,5★ et plus</option>
              <option value="4">4★ et plus</option>
              <option value="3">3★ et plus</option>
            </select>
          </div>
          <button type="button" class="mkt-btn secondary sm block" wire:click="resetFilters">Réinitialiser tout</button>
        </div>
      </aside>

    </div>
  </section>

</div>

<x-custom-blocks page="producteurs" :reveal="false" />

</div>
