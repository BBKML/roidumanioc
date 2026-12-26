@php
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
@endphp
<div class="mkt mkt-page">

  <section class="mkt-hero">
    <div class="mkt-wrap">
      <p class="mkt-eyebrow" style="color:var(--mkt-p200)">Marketplace B2B</p>
      <h1>Catalogue produits</h1>
      <p class="mkt-muted" style="margin-top:.5rem">{{ $totalCount }} lot(s) disponible(s) auprès de producteurs et coopératives vérifiés.</p>

      <div class="mkt-search-bar" style="margin-top:1.5rem">
        <input type="text" wire:model.live.debounce.400ms="search" placeholder="Rechercher une variété, un dérivé, un producteur…" aria-label="Rechercher un produit">
        <select wire:model.live="zone" aria-label="Zone de production">
          <option value="">Toutes zones</option>
          @foreach ($zones as $z)
            <option value="{{ $z }}">{{ $z }}</option>
          @endforeach
        </select>
        <button type="button" class="mkt-btn" onclick="this.closest('.mkt-search-bar').querySelector('input').focus()">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          Rechercher
        </button>
      </div>

      <div class="mkt-chips" style="margin-top:1rem">
        <button type="button" class="mkt-chip {{ $activityType === '' ? 'on' : '' }}" wire:click="$set('activityType', '')">Tous les dérivés</button>
        @foreach ($activityTypes as $type)
          <button type="button" class="mkt-chip {{ $activityType === $type->value ? 'on' : '' }}" wire:click="$set('activityType', '{{ $type->value }}')">{{ $type->label() }}</button>
        @endforeach
        <button type="button" class="mkt-chip {{ $availableNow ? 'on' : '' }}" wire:click="$set('availableNow', {{ $availableNow ? 'false' : 'true' }})">Expédition immédiate</button>
      </div>
    </div>
  </section>

  <section class="mkt-section">
    <div class="mkt-wrap mkt-cols-8-4">

      <div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;flex-wrap:wrap;gap:.6rem">
          <p class="mkt-muted" style="font-size:.86rem">Affichage de {{ $offers->firstItem() ?? 0 }} à {{ $offers->lastItem() ?? 0 }} sur {{ $offers->total() }} produits</p>
          <select wire:model.live="sort" class="mkt-btn secondary sm" style="padding-right:1.6rem" aria-label="Trier">
            <option value="recent">Plus récent</option>
            <option value="price_asc">Prix croissant</option>
            <option value="price_desc">Prix décroissant</option>
          </select>
        </div>
        <x-adm.loading-note target="search, zone, activityType, sort, availableNow" />

        @if ($offers->isEmpty())
          <div class="mkt-card pad-lg mkt-empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4v16l7-2 7 2V4l-7 2-7-2z"/></svg>
            <p><b>Aucun produit ne correspond à ces critères.</b></p>
            <p class="mkt-subtle">Essayez d'élargir la zone ou la catégorie recherchée.</p>
            <button type="button" class="mkt-btn secondary sm" style="margin-top:1rem" wire:click="resetFilters">Réinitialiser les filtres</button>
          </div>
        @else
          <div class="mkt-grid">
            @foreach ($offers as $offer)
              @php
                $tier1 = $offer->priceTiers->first();
                $displayPrice = $tier1?->price ?? $offer->price_indicative;
                $rating = $offer->producerProfile->averageRating();
              @endphp
              <article class="mkt-product-card" wire:key="offer-{{ $offer->id }}">
                <a href="{{ route('products.show', $offer) }}" wire:navigate class="mkt-product-photo">
                  <img loading="lazy" src="{{ $offer->photos->first() ? asset('storage/'.$offer->photos->first()->path) : asset('img/champ-manioc.jpg') }}" alt="{{ $offer->product_name }}">
                  @if ($offer->quality_grade)
                    <span class="mkt-badge success">{{ $offer->quality_grade }}</span>
                  @endif
                </a>
                <div class="mkt-product-body">
                  <a href="{{ route('products.show', $offer) }}" wire:navigate class="mkt-product-title">{{ $offer->product_name }}</a>
                  <div class="mkt-product-meta">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 6-9 12-9 12S3 16 3 10a9 9 0 1 1 18 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                    {{ $offer->producerProfile->zone }}
                    @if ($rating)
                      <span class="mkt-rating" style="margin-left:auto">
                        <svg viewBox="0 0 20 20"><path d="M10 1l2.7 6 6.6.6-5 4.4 1.5 6.5L10 15l-5.8 3.5 1.5-6.5-5-4.4 6.6-.6z"/></svg>
                        {{ number_format($rating, 1) }}
                      </span>
                    @endif
                  </div>
                  <p class="mkt-muted" style="font-size:.8rem">{{ $offer->producerProfile->business_name }}</p>
                  <div class="mkt-product-price">
                    <b>{{ $displayPrice ? $fcfa($displayPrice) : 'Prix à convenir' }}</b>
                    <span class="unit">/ {{ $offer->unit->label() }}</span>
                    <div class="mkt-product-stock">
                      Disponible {{ number_format((float) $offer->quantity, 0, ',', ' ') }} {{ $offer->unit->label() }}
                      @if ($offer->min_order_quantity)
                        · MOQ {{ number_format((float) $offer->min_order_quantity, 0, ',', ' ') }} {{ $offer->unit->label() }}
                      @endif
                    </div>
                  </div>
                </div>
                <div class="mkt-product-actions">
                  <a href="{{ route('products.show', $offer) }}" wire:navigate class="mkt-btn secondary sm">Voir le produit</a>
                  <a href="{{ \App\Filament\Espace\Pages\ContactOffer::getUrl(['offer' => $offer]) }}" class="mkt-btn sm">Demander un devis</a>
                </div>
              </article>
            @endforeach
          </div>

          {{ $offers->links('vendor.pagination.marketplace') }}
        @endif
      </div>

      <aside>
        <button type="button" id="mktFiltersToggle" wire:ignore.self class="mkt-btn secondary sm block mkt-filters-toggle" aria-controls="mktFiltersPanel" aria-expanded="false">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="6" x2="20" y2="6"/><circle cx="9" cy="6" r="2" fill="currentColor" stroke="none"/><line x1="4" y1="12" x2="20" y2="12"/><circle cx="15" cy="12" r="2" fill="currentColor" stroke="none"/><line x1="4" y1="18" x2="20" y2="18"/><circle cx="11" cy="18" r="2" fill="currentColor" stroke="none"/></svg>
          Filtres
        </button>
        <div class="mkt-filters" id="mktFiltersPanel" wire:ignore.self>
          <div class="mkt-filter-group">
            <h4>Catégories & Dérivés</h4>
            <label class="mkt-filter-row">
              <span><input type="radio" wire:model.live="activityType" value="">Tous les dérivés</span>
            </label>
            @foreach ($activityTypes as $type)
              <label class="mkt-filter-row">
                <span><input type="radio" wire:model.live="activityType" value="{{ $type->value }}">{{ $type->label() }}</span>
              </label>
            @endforeach
          </div>
          <div class="mkt-filter-group">
            <h4>Bassin de production</h4>
            <select wire:model.live="zone" style="width:100%;padding:.5rem;border-radius:var(--mkt-r-md);border:1px solid var(--mkt-border-strong);font-family:inherit">
              <option value="">Toutes zones</option>
              @foreach ($zones as $z)
                <option value="{{ $z }}">{{ $z }}</option>
              @endforeach
            </select>
          </div>
          <div class="mkt-filter-group">
            <label class="mkt-filter-row">
              <span><input type="checkbox" wire:model.live="availableNow">Disponible maintenant</span>
            </label>
          </div>
          <button type="button" class="mkt-btn secondary sm block" wire:click="resetFilters">Réinitialiser tout</button>
        </div>

        <div class="mkt-card pad" style="margin-top:1.25rem;text-align:center">
          <h3 class="mkt-h2" style="font-size:1rem">Vous ne trouvez pas votre produit ?</h3>
          <p class="mkt-muted" style="font-size:.84rem;margin:.5rem 0 1rem">Publiez ce que vous recherchez — les producteurs pourront vous répondre directement.</p>
          <a href="{{ route('needs.index') }}" wire:navigate class="mkt-btn block">Publier une demande</a>
        </div>
      </aside>

    </div>
  </section>

</div>
