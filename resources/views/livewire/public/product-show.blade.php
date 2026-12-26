@php
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $photos = $offer->photos;
    $tiers = $offer->priceTiers;
    $basePrice = $tiers->first()?->price ?? $offer->price_indicative ?? 0;
    $tiersJson = \Illuminate\Support\Js::from($tiers->map(fn ($t) => ['min' => (float) $t->min_quantity, 'price' => $t->price])->values());
@endphp
<div class="mkt mkt-page" x-data="{
    mainImage: 0,
    tab: 'technique',
    qty: {{ (float) ($offer->min_order_quantity ?: $offer->quantity) }},
    tiers: {{ $tiersJson }},
    basePrice: {{ $basePrice }},
    unitPrice() {
        if (! this.tiers.length) return this.basePrice;
        let applicable = this.tiers.filter(t => this.qty >= t.min).sort((a,b) => b.min - a.min)[0];
        return applicable ? applicable.price : this.tiers[0].price;
    },
    total() { return Math.round(this.qty * this.unitPrice()); },
}">

  <div class="mkt-wrap" style="padding-top:1.5rem">
    <p class="mkt-subtle">
      <a href="{{ route('products.index') }}" wire:navigate>Catalogue</a> ›
      <a href="{{ route('producers.show', $producer) }}" wire:navigate>{{ $producer->business_name }}</a> ›
      {{ $offer->product_name }}
    </p>
  </div>

  <section class="mkt-section" style="padding-top:1rem">
    <div class="mkt-wrap mkt-cols-2">

      {{-- Colonne gauche : galerie + producteur --}}
      <div>
        <div class="mkt-gallery-main">
          @if ($photos->isNotEmpty())
            @foreach ($photos as $i => $photo)
              <img x-show="mainImage === {{ $i }}" src="{{ asset('storage/'.$photo->path) }}" alt="{{ $offer->product_name }}">
            @endforeach
          @else
            <img src="{{ asset('img/champ-manioc.jpg') }}" alt="{{ $offer->product_name }}">
          @endif
        </div>
        @if ($photos->count() > 1)
          <div class="mkt-gallery-thumbs">
            @foreach ($photos as $i => $photo)
              <button type="button" class="mkt-gallery-thumb" :class="{ on: mainImage === {{ $i }} }" @click="mainImage = {{ $i }}">
                <img src="{{ asset('storage/'.$photo->path) }}" alt="">
              </button>
            @endforeach
          </div>
        @endif

        <div class="mkt-card pad" style="margin-top:1.5rem">
          <div style="display:flex;align-items:center;gap:.9rem">
            <div class="mkt-avatar">
              @if ($producer->logo_path)
                <img src="{{ asset('storage/'.$producer->logo_path) }}" alt="">
              @else
                {{ \Illuminate\Support\Str::substr($producer->business_name, 0, 2) }}
              @endif
            </div>
            <div>
              <b>{{ $producer->business_name }}</b>
              @if ($producer->isVerified())
                <span class="mkt-badge success" style="margin-left:.4rem">Vérifié</span>
              @endif
              <p class="mkt-muted" style="font-size:.82rem">{{ $producer->zone }}</p>
            </div>
          </div>
          <div class="mkt-supplier-stats">
            <div><b>{{ $producer->cropOffers()->published()->count() }}</b><span>Produits</span></div>
            <div><b>{{ $averageRating ? number_format($averageRating, 1) : '—' }}/5</b><span>{{ $reviewsCount }} avis</span></div>
            <div><b>{{ number_format($producer->totalVolumeDelivered(), 0, ',', ' ') }}</b><span>Livré (unités)</span></div>
          </div>
          <div style="display:flex;gap:.6rem;margin-top:1rem">
            <a href="{{ route('producers.show', $producer) }}" wire:navigate class="mkt-btn secondary sm block">Fiche producteur</a>
          </div>
        </div>
      </div>

      {{-- Colonne droite : infos + simulateur --}}
      <div>
        @if ($offer->quality_grade)
          <span class="mkt-badge success">{{ $offer->quality_grade }}</span>
        @endif
        <h1 class="mkt-h1" style="margin-top:.6rem">{{ $offer->product_name }}</h1>
        @if ($offer->variety)
          <p class="mkt-muted" style="margin-top:.3rem">Variété : {{ $offer->variety }}</p>
        @endif

        <div class="mkt-kv" style="margin-top:1.25rem;padding-top:1.25rem;border-top:1px solid var(--mkt-border)">
          <dt>Localisation</dt><dd>{{ $offer->location }}</dd>
          <dt>Disponible</dt><dd>{{ number_format((float) $offer->quantity, 0, ',', ' ') }} {{ $offer->unit->label() }}</dd>
          @if ($offer->min_order_quantity)
            <dt>Quantité minimale (MOQ)</dt><dd>{{ number_format((float) $offer->min_order_quantity, 0, ',', ' ') }} {{ $offer->unit->label() }}</dd>
          @endif
          <dt>Statut</dt><dd>{{ $offer->is_available ? 'En stock' : 'Indisponible' }}</dd>
        </div>

        @if ($tiers->isNotEmpty())
          <div class="mkt-card pad" style="margin-top:1.25rem">
            <p class="mkt-eyebrow">Grille tarifaire dégressive</p>
            <table class="mkt-tier-table" style="margin-top:.6rem">
              <thead><tr><th>Quantité</th><th>Prix / {{ $offer->unit->label() }}</th></tr></thead>
              <tbody>
                @foreach ($tiers as $tier)
                  <tr :class="{ on: unitPrice() === {{ $tier->price }} }">
                    <td>{{ number_format((float) $tier->min_quantity, 0, ',', ' ') }}+ {{ $offer->unit->label() }}</td>
                    <td class="price">{{ $fcfa($tier->price) }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif

        <div class="mkt-card pad-lg" style="margin-top:1.25rem">
          <p class="mkt-eyebrow">Simuler une commande</p>
          <div style="display:flex;align-items:center;gap:1rem;margin-top:.8rem;flex-wrap:wrap">
            <div class="mkt-qty-stepper">
              <button type="button" @click="qty = Math.max({{ (float) ($offer->min_order_quantity ?: 1) }}, qty - 1)">−</button>
              <input type="number" x-model.number="qty" min="{{ (float) ($offer->min_order_quantity ?: 1) }}">
              <button type="button" @click="qty = qty + 1">+</button>
            </div>
            <span class="mkt-muted">{{ $offer->unit->label() }}</span>
          </div>
          <div class="mkt-kv" style="margin-top:1rem">
            <dt>Prix unitaire</dt><dd x-text="unitPrice().toLocaleString('fr-FR') + ' FCFA'"></dd>
            <dt><b>Total indicatif</b></dt><dd><b x-text="total().toLocaleString('fr-FR') + ' FCFA'"></b></dd>
          </div>
          <div style="display:flex;gap:.7rem;margin-top:1.2rem;flex-wrap:wrap">
            <a href="{{ \App\Filament\Espace\Pages\OrderOffer::getUrl(['offer' => $offer]) }}" class="mkt-btn lg">Commander ce lot</a>
            <a href="{{ \App\Filament\Espace\Pages\ContactOffer::getUrl(['offer' => $offer]) }}" class="mkt-btn secondary lg">Demander un devis</a>
          </div>
          <p class="mkt-subtle" style="margin-top:.8rem">Estimation indicative — la quantité et le prix final sont confirmés avec le producteur avant validation.</p>
        </div>
      </div>

    </div>
  </section>

  {{-- Onglets --}}
  <section class="mkt-section" style="padding-top:0">
    <div class="mkt-wrap">
      <div class="mkt-tabs">
        <button type="button" class="mkt-tab" :class="{ on: tab === 'technique' }" @click="tab = 'technique'">Fiche technique</button>
        <button type="button" class="mkt-tab" :class="{ on: tab === 'avis' }" @click="tab = 'avis'">Avis producteur ({{ $reviewsCount }})</button>
      </div>

      <div class="mkt-card pad-lg" style="margin-top:1.25rem" x-show="tab === 'technique'">
        @if ($offer->description)
          <p style="white-space:pre-line">{{ $offer->description }}</p>
        @else
          <p class="mkt-muted">Aucune fiche technique détaillée fournie pour ce lot.</p>
        @endif
      </div>

      <div class="mkt-card pad-lg" style="margin-top:1.25rem" x-show="tab === 'avis'">
        @if ($reviews->isEmpty())
          <p class="mkt-muted">Aucun avis pour l'instant.</p>
        @else
          <div style="display:flex;flex-direction:column;gap:1rem">
            @foreach ($reviews as $review)
              <div style="padding-bottom:1rem;border-bottom:1px solid var(--mkt-border)">
                <div style="display:flex;align-items:center;justify-content:space-between">
                  <b>{{ $review->rater->name }}</b>
                  <span class="mkt-rating"><svg viewBox="0 0 20 20"><path d="M10 1l2.7 6 6.6.6-5 4.4 1.5 6.5L10 15l-5.8 3.5 1.5-6.5-5-4.4 6.6-.6z"/></svg>{{ $review->rating }}/5</span>
                </div>
                @if ($review->comment)
                  <p class="mkt-muted" style="font-size:.86rem;margin-top:.4rem">{{ $review->comment }}</p>
                @endif
              </div>
            @endforeach
          </div>
        @endif
      </div>

      @if ($related->isNotEmpty())
        <div style="margin-top:2.5rem">
          <h3 class="mkt-h2">Autres produits de {{ $producer->business_name }}</h3>
          <div class="mkt-grid" style="margin-top:1rem">
            @foreach ($related as $r)
              <article class="mkt-product-card" wire:key="related-{{ $r->id }}">
                <a href="{{ route('products.show', $r) }}" wire:navigate class="mkt-product-photo">
                  <img loading="lazy" src="{{ $r->photos->first() ? asset('storage/'.$r->photos->first()->path) : asset('img/champ-manioc.jpg') }}" alt="{{ $r->product_name }}">
                </a>
                <div class="mkt-product-body">
                  <a href="{{ route('products.show', $r) }}" wire:navigate class="mkt-product-title">{{ $r->product_name }}</a>
                  <div class="mkt-product-price">
                    <b>{{ $r->price_indicative ? $fcfa($r->price_indicative) : 'Prix à convenir' }}</b>
                    <span class="unit">/ {{ $r->unit->label() }}</span>
                  </div>
                </div>
              </article>
            @endforeach
          </div>
        </div>
      @endif
    </div>
  </section>

</div>
