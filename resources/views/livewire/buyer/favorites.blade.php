<div class="mkt mkt-embedded">

  <div class="mkt-card-head">
    <div>
      <h2 class="mkt-h2">Mes favoris</h2>
      <p class="mkt-muted" style="font-size:.86rem;margin-top:.3rem">Les producteurs que vous avez mis de côté depuis le catalogue public.</p>
    </div>
    <a href="{{ route('producers.index') }}" wire:navigate class="mkt-btn secondary sm">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3.2"/><path d="M3.5 20c.7-3.4 3-5 5.5-5s4.8 1.6 5.5 5"/></svg>
      Voir le catalogue
    </a>
  </div>

  @if ($favorites->isEmpty())
    <div class="mkt-card pad-lg mkt-empty">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-7-4.35-9.5-8.5C1 9 2.5 5.5 6 5c2-.3 3.7.8 6 3 2.3-2.2 4-3.3 6-3 3.5.5 5 4 3.5 7.5C19 16.65 12 21 12 21z"/></svg>
      <p><b>Vous n'avez encore ajouté aucun producteur à vos favoris.</b></p>
      <a href="{{ route('producers.index') }}" wire:navigate class="mkt-btn sm" style="margin-top:.8rem">Parcourir les producteurs</a>
    </div>
  @else
    <div class="mkt-grid">
      @foreach ($favorites as $producer)
        <article class="mkt-supplier-card" wire:key="fav-{{ $producer->id }}">
          <div class="mkt-card-head" style="margin-bottom:.6rem">
            <b>{{ $producer->business_name }}</b>
            @if ($producer->isVerified())
              <span class="mkt-badge success">Vérifié</span>
            @endif
          </div>

          <p class="mkt-muted" style="font-size:.84rem;margin:0 0 .4rem">{{ $producer->activity_type->label() }} · {{ $producer->zone }}</p>
          <p style="font-size:.86rem;margin:0 0 .8rem">
            @if ($producer->reviews_count > 0)
              {{ number_format((float) $producer->avg_rating, 1, ',', ' ') }}/5 sur {{ $producer->reviews_count }} avis
            @else
              Pas encore d'évaluation
            @endif
          </p>

          @if ($producer->cropOffers->isNotEmpty())
            <ul style="list-style:none;margin:0 0 .8rem;padding:0;display:flex;flex-direction:column;gap:.3rem;font-size:.84rem">
              @foreach ($producer->cropOffers as $offer)
                <li><a href="{{ route('learner.buyer.offers.contact', $offer) }}" wire:navigate style="color:var(--mkt-p700);font-weight:600">{{ $offer->product_name }} →</a></li>
              @endforeach
            </ul>
          @endif

          <div style="display:flex;justify-content:flex-end;padding-top:.6rem;border-top:1px solid var(--mkt-border)">
            <button class="mkt-btn danger sm" wire:click="unfavorite({{ $producer->id }})" data-confirm="Retirer {{ $producer->business_name }} de vos favoris ?" title="Retirer des favoris">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M9 7V5h6v2M6 7l1 13h10l1-13"/></svg>
            </button>
          </div>
        </article>
      @endforeach
    </div>
  @endif

</div>
