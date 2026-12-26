@php
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $qty = fn ($n) => number_format((float) $n, 0, ',', ' ');
    $photos = $offer->photos;
    $tiers = $offer->priceTiers;
    $basePrice = $tiers->first()?->price ?? $offer->price_indicative ?? 0;
    $tiersJson = \Illuminate\Support\Js::from($tiers->map(fn ($t) => ['min' => (float) $t->min_quantity, 'price' => $t->price])->values());
    $unit = $offer->unit->label();
@endphp
<div x-data="{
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

  {{-- En-tête de fiche commun (formation, produit, producteur) : fil d'Ariane, titre, infos
       clés, prix, actions — la galerie photo tient la place de l'image. --}}
  <x-page-hero variant="detail"
      :eyebrow="$producer->activity_type->label()"
      :title="$offer->product_name"
      :crumbs="[[__('site.nav.connect'), route('products.index')], [$producer->business_name, route('producers.show', $producer)], [$offer->product_name]]">
    <p class="page-hero-desc">
      @if ($offer->variety)Variété {{ $offer->variety }} — @endif
      proposé par <a href="{{ route('producers.show', $producer) }}" style="color:var(--leaf);font-weight:700">{{ $producer->business_name }}</a>@if ($producer->isVerified()), producteur vérifié par l'équipe @endif.
    </p>
    <ul class="page-hero-meta">
      <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 6-9 12-9 12S3 16 3 10a9 9 0 1 1 18 0Z"/><circle cx="12" cy="10" r="3"/></svg>{{ $offer->location }}</li>
      <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8l9-5 9 5v8l-9 5-9-5z"/><path d="M3 8l9 5 9-5"/></svg>{{ $qty($offer->quantity) }} {{ $unit }} disponibles</li>
      @if ($offer->min_order_quantity)
        <li>Commande minimale : {{ $qty($offer->min_order_quantity) }} {{ $unit }}</li>
      @endif
      @if ($offer->quality_grade)
        <li class="is-verified">{{ $offer->quality_grade }}</li>
      @endif
      <li>{{ $offer->is_available ? 'En stock' : 'Momentanément indisponible' }}</li>
    </ul>
    <p class="page-hero-price">
      @if ($basePrice > 0)
        <span>{{ $tiers->count() > 1 ? 'À partir de' : 'Prix indicatif' }}</span><b>{{ $fcfa($tiers->min('price') ?? $basePrice) }}</b><span>/ {{ $unit }}</span>
      @else
        <b>Prix à négocier</b>
      @endif
    </p>
    <x-slot:actions>
      <a href="{{ \App\Filament\Espace\Pages\OrderOffer::getUrl(['offer' => $offer]) }}" class="btn gold">Commander ce lot</a>
      <a href="{{ \App\Filament\Espace\Pages\ContactOffer::getUrl(['offer' => $offer]) }}" class="btn ghost">Demander un devis</a>
    </x-slot:actions>
    <x-slot:media>
      <figure class="page-hero-figure">
        @if ($photos->isNotEmpty())
          @foreach ($photos as $i => $photo)
            <img x-show="mainImage === {{ $i }}" @if (! $loop->first) style="display:none" @endif src="{{ asset('storage/'.$photo->path) }}" alt="{{ $offer->product_name }}" decoding="async" @if ($loop->first) fetchpriority="high" @endif>
          @endforeach
        @else
          <img src="{{ asset('img/champ-manioc.jpg') }}" alt="{{ $offer->product_name }}" decoding="async" fetchpriority="high">
        @endif
      </figure>
      @if ($photos->count() > 1)
        <div class="hero-gallery-thumbs">
          @foreach ($photos as $i => $photo)
            <button type="button" :class="{ on: mainImage === {{ $i }} }" @click="mainImage = {{ $i }}" aria-label="Photo {{ $i + 1 }}">
              <img src="{{ asset('storage/'.$photo->path) }}" alt="">
            </button>
          @endforeach
        </div>
      @endif
    </x-slot:media>
  </x-page-hero>

<div class="mkt mkt-embedded mkt-site">

  <section class="mkt-section">
    <div class="mkt-wrap mkt-cols-2">

      {{-- Colonne gauche : grille tarifaire + simulateur --}}
      <div>
        @if ($tiers->isNotEmpty())
          <div class="mkt-card pad" style="margin-bottom:1.25rem">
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

        <div class="mkt-card pad-lg">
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

      {{-- Colonne droite : le producteur --}}
      <aside>
        <div class="mkt-card pad">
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
            <a href="{{ route('producers.show', $producer) }}" class="mkt-btn secondary sm block">Fiche producteur</a>
          </div>
        </div>
      </aside>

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
                <a href="{{ route('products.show', $r) }}" class="mkt-product-photo">
                  <img loading="lazy" src="{{ $r->photos->first() ? asset('storage/'.$r->photos->first()->path) : asset('img/champ-manioc.jpg') }}" alt="{{ $r->product_name }}">
                </a>
                <div class="mkt-product-body">
                  <a href="{{ route('products.show', $r) }}" class="mkt-product-title">{{ $r->product_name }}</a>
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

</div>
