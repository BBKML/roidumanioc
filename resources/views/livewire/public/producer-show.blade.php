@php
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $p = $producerProfile;
    $showcase = $p->showcase ?? [];
@endphp
@php
    $coverUrl = $p->cover_image_path
        ? asset('storage/'.$p->cover_image_path)
        : (($firstPhoto = $offers->first()?->photos->first()) ? asset('storage/'.$firstPhoto->path) : asset('img/recolte-village.jpg'));
@endphp
<div x-data="{ tab: 'lots' }">

  {{-- En-tête de fiche commun (formation, produit, producteur). --}}
  <x-page-hero variant="detail"
      :eyebrow="$p->activity_type->label()"
      :title="$p->business_name"
      :image="$coverUrl"
      :image-alt="$p->business_name"
      :crumbs="[[__('site.nav.connect'), route('products.index')], [__('site.market.producers'), route('producers.index')], [$p->business_name]]">
    <x-slot:top>
      <div class="page-hero-logo" aria-hidden="true">
        @if ($p->logo_path)
          <img src="{{ asset('storage/'.$p->logo_path) }}" alt="">
        @else
          {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($p->business_name, 0, 2)) }}
        @endif
      </div>
    </x-slot:top>
    <ul class="page-hero-meta">
      @if ($p->isVerified())
        <li class="is-verified"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>{{ __('site.market.verified_badge') }}</li>
      @endif
      @if ($p->zone)
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 6-9 12-9 12S3 16 3 10a9 9 0 1 1 18 0Z"/><circle cx="12" cy="10" r="3"/></svg>{{ $p->zone }}</li>
      @endif
      <li><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 1l2.7 6 6.6.6-5 4.4 1.5 6.5L10 15l-5.8 3.5 1.5-6.5-5-4.4 6.6-.6z"/></svg>{{ $averageRating ? number_format($averageRating, 1, ',', ' ').'/5' : 'Pas encore noté' }} · {{ $reviewsCount }} avis</li>
      @if ($p->rccm_number)
        <li>RCCM {{ $p->rccm_number }}</li>
      @endif
    </ul>
    <x-slot:actions>
      <a href="#lots" class="btn gold" @click="tab = 'lots'">Voir ses offres ({{ $offers->total() }})</a>
      @auth
        <form method="POST" action="{{ route('producers.favorite.toggle', $p) }}">
          @csrf
          <button type="submit" class="btn ghost">{{ $isFavorite ? '★ Dans vos favoris' : '☆ Ajouter aux favoris' }}</button>
        </form>
      @else
        <a href="{{ route('login') }}" class="btn ghost">Se connecter pour suivre ce producteur</a>
      @endauth
    </x-slot:actions>
    <x-slot:stats>
      <div><b>{{ $offers->total() }}</b><span>Offre{{ $offers->total() > 1 ? 's' : '' }} publiée{{ $offers->total() > 1 ? 's' : '' }}</span></div>
      <div><b>{{ $p->completedOrdersCount() }}</b><span>Commande{{ $p->completedOrdersCount() > 1 ? 's' : '' }} livrée{{ $p->completedOrdersCount() > 1 ? 's' : '' }}</span></div>
      @if ($p->years_active)
        <div><b>{{ $p->years_active }} an{{ $p->years_active > 1 ? 's' : '' }}</b><span>D'activité</span></div>
      @endif
    </x-slot:stats>
  </x-page-hero>

<div class="mkt mkt-embedded mkt-site">

  <section class="mkt-section">
    <div class="mkt-wrap">

      @if (filled($p->bio))
        <div class="mkt-card pad-lg">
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

      <div class="mkt-tabs" id="lots" style="margin-top:2rem;scroll-margin-top:110px">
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
                <a href="{{ route('products.show', $offer) }}" class="mkt-product-photo">
                  <img loading="lazy" src="{{ $photo ? asset('storage/'.$photo->path) : asset('img/champ-manioc.jpg') }}" alt="{{ $offer->product_name }}">
                  @if ($offer->quality_grade)<span class="mkt-badge success">{{ $offer->quality_grade }}</span>@endif
                </a>
                <div class="mkt-product-body">
                  <a href="{{ route('products.show', $offer) }}" class="mkt-product-title">{{ $offer->product_name }}</a>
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
                  <a href="{{ route('products.show', $offer) }}" class="mkt-btn secondary sm">Voir fiche</a>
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
                    <a href="{{ route('login') }}" class="mkt-btn secondary sm block">Se connecter pour commander</a>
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

</div>
