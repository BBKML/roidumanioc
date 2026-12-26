@php
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $p = $producerProfile;
    $showcase = $p->showcase ?? [];
@endphp
<div class="mkt mkt-page" x-data="{ tab: 'lots' }">

  <section class="mkt-hero" style="padding-block:2rem; @if ($p->cover_image_path) background-image:linear-gradient(180deg,rgba(22,39,28,.55),rgba(22,39,28,.88)),url('{{ asset('storage/'.$p->cover_image_path) }}');background-size:cover;background-position:center @endif">
    <div class="mkt-wrap">
      <a href="{{ route('producers.index') }}" wire:navigate class="mkt-muted" style="font-size:.84rem">← Retour aux producteurs</a>

      <div style="display:flex;align-items:center;gap:1.25rem;margin-top:1.25rem;flex-wrap:wrap">
        <div class="mkt-avatar" style="width:72px;height:72px;font-size:1.4rem">
          @if ($p->logo_path)
            <img src="{{ asset('storage/'.$p->logo_path) }}" alt="">
          @else
            {{ \Illuminate\Support\Str::substr($p->business_name, 0, 2) }}
          @endif
        </div>
        <div style="flex:1;min-width:200px">
          <div style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap">
            <h1 style="font-size:1.5rem">{{ $p->business_name }}</h1>
            @if ($p->isVerified())
              <span class="mkt-badge success"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="dot" style="width:11px;height:11px"><path d="M20 6 9 17l-5-5"/></svg>Vérifié</span>
            @endif
          </div>
          <p class="mkt-muted" style="margin-top:.3rem">
            {{ $p->activity_type->label() }} · {{ $p->zone }}
            @if ($p->rccm_number) · RCCM {{ $p->rccm_number }} @endif
          </p>
          <div style="display:flex;align-items:center;gap:.4rem;margin-top:.5rem">
            <span class="mkt-rating">
              <svg viewBox="0 0 20 20"><path d="M10 1l2.7 6 6.6.6-5 4.4 1.5 6.5L10 15l-5.8 3.5 1.5-6.5-5-4.4 6.6-.6z"/></svg>
              {{ $averageRating ? number_format($averageRating, 1) : '—' }}
            </span>
            <span class="mkt-muted" style="font-size:.82rem">({{ $reviewsCount }} avis)</span>
          </div>
        </div>
        <div>
          @auth
            <form method="POST" action="{{ route('producers.favorite.toggle', $p) }}">
              @csrf
              <button type="submit" class="mkt-btn {{ $isFavorite ? '' : 'secondary' }} sm">{{ $isFavorite ? '★ Dans vos favoris' : '☆ Ajouter aux favoris' }}</button>
            </form>
          @else
            <a href="{{ route('login') }}" class="mkt-btn secondary sm">Se connecter pour suivre ce producteur</a>
          @endauth
        </div>
      </div>
    </div>
  </section>

  <section class="mkt-section" style="padding-top:1.5rem">
    <div class="mkt-wrap">

      <div class="mkt-kpi-grid">
        <div class="mkt-kpi">
          <div class="mkt-kpi-top"><span class="mkt-kpi-label">Offres publiées</span></div>
          <div class="mkt-kpi-value">{{ $offers->total() }}</div>
        </div>
        <div class="mkt-kpi">
          <div class="mkt-kpi-top"><span class="mkt-kpi-label">Note moyenne</span></div>
          <div class="mkt-kpi-value">{{ $averageRating ? number_format($averageRating, 1) : '—' }}/5</div>
          <div class="mkt-kpi-hint flat">{{ $reviewsCount }} avis reçus</div>
        </div>
        <div class="mkt-kpi">
          <div class="mkt-kpi-top"><span class="mkt-kpi-label">Commandes livrées</span></div>
          <div class="mkt-kpi-value">{{ $p->completedOrdersCount() }}</div>
        </div>
        <div class="mkt-kpi">
          <div class="mkt-kpi-top"><span class="mkt-kpi-label">Ancienneté</span></div>
          <div class="mkt-kpi-value">{{ $p->years_active ? $p->years_active.' an'.($p->years_active > 1 ? 's' : '') : '—' }}</div>
        </div>
      </div>

      @if (filled($p->bio))
        <div class="mkt-card pad-lg" style="margin-top:1.5rem">
          <p style="white-space:pre-line">{{ $p->bio }}</p>
          @if (filled($p->capacity_note))
            <p class="mkt-muted" style="margin-top:.7rem;font-size:.86rem">{{ $p->capacity_note }}</p>
          @endif
        </div>
      @endif

      @if (! empty($showcase))
        <div class="mkt-grid" style="margin-top:1.5rem;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
          @foreach ($showcase as $fact)
            <div class="mkt-card pad" style="text-align:center">
              <b style="display:block;font-size:1.1rem">{{ $fact['value'] ?? '' }}</b>
              <span class="mkt-subtle">{{ $fact['label'] ?? '' }}</span>
            </div>
          @endforeach
        </div>
      @endif

      <div class="mkt-tabs" style="margin-top:2rem">
        <button type="button" class="mkt-tab" :class="{ on: tab === 'lots' }" @click="tab = 'lots'">Catalogue & Lots ({{ $offers->total() }})</button>
        <button type="button" class="mkt-tab" :class="{ on: tab === 'avis' }" @click="tab = 'avis'">Avis & Historique ({{ $reviewsCount }})</button>
      </div>

      <div x-show="tab === 'lots'" style="margin-top:1.5rem">
        @if ($offers->isEmpty())
          <div class="mkt-card pad-lg mkt-empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8l9-5 9 5v8l-9 5-9-5z"/><path d="M3 8l9 5 9-5"/></svg>
            <p><b>Aucune offre publiée pour le moment.</b></p>
            <span class="mkt-subtle">Ce producteur n'a pas de lot disponible en ce moment — revenez plus tard.</span>
          </div>
        @else
          <div class="mkt-grid">
            @foreach ($offers as $offer)
              @php $photo = $offer->photos->first(); $tier1 = $offer->priceTiers->first(); @endphp
              <article class="mkt-product-card" wire:key="offer-{{ $offer->id }}">
                <a href="{{ route('products.show', $offer) }}" wire:navigate class="mkt-product-photo">
                  <img loading="lazy" src="{{ $photo ? asset('storage/'.$photo->path) : asset('img/champ-manioc.jpg') }}" alt="{{ $offer->product_name }}">
                  @if ($offer->quality_grade)<span class="mkt-badge success">{{ $offer->quality_grade }}</span>@endif
                </a>
                <div class="mkt-product-body">
                  <a href="{{ route('products.show', $offer) }}" wire:navigate class="mkt-product-title">{{ $offer->product_name }}</a>
                  <p class="mkt-muted" style="font-size:.8rem">
                    {{ number_format((float) $offer->quantity, 0, ',', ' ') }} {{ $offer->unit->label() }} disponibles
                    @if ($offer->variety) · {{ $offer->variety }} @endif
                  </p>
                  <div class="mkt-product-price">
                    <b>{{ ($tier1?->price ?? $offer->price_indicative) ? $fcfa($tier1?->price ?? $offer->price_indicative) : 'Prix à négocier' }}</b>
                    <span class="unit">/ {{ $offer->unit->label() }}</span>
                  </div>
                </div>
                <div class="mkt-product-actions" style="flex-wrap:wrap">
                  <a href="{{ route('products.show', $offer) }}" wire:navigate class="mkt-btn secondary sm">Voir fiche</a>
                  <a href="{{ \App\Filament\Espace\Pages\ContactOffer::getUrl(['offer' => $offer]) }}" class="mkt-btn sm">Négocier</a>
                </div>
                @auth
                  @if (auth()->user()->isBuyer())
                    <div style="padding:0 1.1rem 1.1rem">
                      <a href="{{ \App\Filament\Espace\Pages\OrderOffer::getUrl(['offer' => $offer]) }}" class="mkt-btn sm block">Passer une commande</a>
                    </div>
                  @else
                    <div style="padding:0 1.1rem 1.1rem">
                      <a href="{{ \App\Filament\Espace\Pages\BuyerProfileSettings::getUrl() }}" class="mkt-btn secondary sm block">Activer mon espace acheteur pour commander</a>
                    </div>
                  @endif
                @else
                  <div style="padding:0 1.1rem 1.1rem">
                    <a href="{{ route('login') }}" wire:navigate class="mkt-btn secondary sm block">Se connecter pour commander</a>
                  </div>
                @endauth
              </article>
            @endforeach
          </div>
          <div style="margin-top:1rem">{{ $offers->links('vendor.pagination.marketplace') }}</div>
        @endif
      </div>

      <div x-show="tab === 'avis'" style="margin-top:1.5rem">
        @if ($reviews->isEmpty())
          <div class="mkt-card pad-lg mkt-empty"><p class="mkt-muted">Aucun avis pour l'instant.</p></div>
        @else
          <div style="display:flex;flex-direction:column;gap:1rem">
            @foreach ($reviews as $review)
              <div class="mkt-card pad">
                <div style="display:flex;align-items:center;justify-content:space-between">
                  <b>{{ $review->rater->name }}</b>
                  <span class="mkt-rating"><svg viewBox="0 0 20 20"><path d="M10 1l2.7 6 6.6.6-5 4.4 1.5 6.5L10 15l-5.8 3.5 1.5-6.5-5-4.4 6.6-.6z"/></svg>{{ $review->rating }}/5</span>
                </div>
                @if ($review->comment)
                  <p class="mkt-muted" style="font-size:.86rem;margin-top:.5rem">{{ $review->comment }}</p>
                @endif
              </div>
            @endforeach
          </div>
        @endif
      </div>

    </div>
  </section>

</div>
