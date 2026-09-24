<div class="mkt mkt-embedded">

  <div class="mkt-card-head">
    <div>
      <h2 class="mkt-h2">Mes offres</h2>
      <p class="mkt-muted" style="font-size:.86rem;margin-top:.3rem">Récoltes, boutures, produits transformés et intrants proposés à la vente.</p>
    </div>
    <a href="{{ route('learner.producer.offers.create') }}" wire:navigate class="mkt-btn">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
      Nouvelle offre
    </a>
  </div>

  @if ($offers->isEmpty())
    <div class="mkt-card pad-lg mkt-empty">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4v16l7-2 7 2V4l-7 2-7-2z"/></svg>
      <p><b>Vous n'avez encore publié aucune offre.</b></p>
      <a href="{{ route('learner.producer.offers.create') }}" wire:navigate class="mkt-btn sm" style="margin-top:.8rem">Créer ma première offre</a>
    </div>
  @else
    <div class="mkt-grid">
      @foreach ($offers as $offer)
        <article class="mkt-product-card" wire:key="offer-{{ $offer->id }}">
          <div class="mkt-product-photo">
            <img src="{{ $offer->photos->isNotEmpty() ? \Illuminate\Support\Facades\Storage::url($offer->photos->first()->path) : asset('img/champ-manioc.jpg') }}" alt="">
            <span class="mkt-badge {{ $offer->status->value === 'publiee' ? 'success' : ($offer->status->value === 'brouillon' ? 'neutral' : 'warning') }}">{{ $offer->status->label() }}</span>
          </div>
          <div class="mkt-product-body">
            <b class="mkt-product-title">{{ $offer->product_name }}</b>
            <p class="mkt-muted" style="font-size:.8rem">
              {{ number_format((float) $offer->quantity, 2, ',', ' ') }} {{ $offer->unit->label() }}
              @if ($offer->variety) · {{ $offer->variety }} @endif
            </p>
            <div class="mkt-product-price">
              <b>{{ $offer->price_indicative ? number_format($offer->price_indicative, 0, ',', ' ').' FCFA' : 'Prix à convenir' }}</b>
              <div class="mkt-muted" style="font-size:.78rem">{{ $offer->location }}</div>
            </div>
          </div>
          <div class="mkt-product-actions" style="align-items:center">
            <button wire:click="toggleAvailability({{ $offer->id }})" class="mkt-badge {{ $offer->is_available ? 'success' : 'warning' }}" style="border:none;cursor:pointer">
              <span class="dot"></span>{{ $offer->is_available ? 'Disponible' : 'Indisponible' }}
            </button>
            <div style="flex:1"></div>
            <a href="{{ route('learner.producer.offers.edit', $offer) }}" wire:navigate class="mkt-btn secondary sm" title="Modifier">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 20h4L20 8l-4-4L4 16v4z"/></svg>
            </a>
            <button class="mkt-btn danger sm" wire:click="delete({{ $offer->id }})" data-confirm="Supprimer cette offre ?" title="Supprimer">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M9 7V5h6v2M6 7l1 13h10l1-13"/></svg>
            </button>
          </div>
        </article>
      @endforeach
    </div>

    {{ $offers->links('vendor.pagination.marketplace') }}
  @endif

</div>
