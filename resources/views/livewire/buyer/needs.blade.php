<div class="mkt mkt-embedded">

  <div class="mkt-card-head">
    <div>
      <h2 class="mkt-h2">Mes besoins</h2>
      <p class="mkt-muted" style="font-size:.86rem;margin-top:.3rem">Publiez ce que vous recherchez — les producteurs pourront vous répondre.</p>
    </div>
    <a href="{{ route('learner.buyer.needs.create') }}" wire:navigate class="mkt-btn">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
      Nouveau besoin
    </a>
  </div>

  @if ($needs->isEmpty())
    <div class="mkt-card pad-lg mkt-empty">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4v16l7-2 7 2V4l-7 2-7-2z"/></svg>
      <p><b>Vous n'avez encore publié aucun besoin.</b></p>
      <a href="{{ route('learner.buyer.needs.create') }}" wire:navigate class="mkt-btn sm" style="margin-top:.8rem">Publier mon premier besoin</a>
    </div>
  @else
    <div class="mkt-grid">
      @foreach ($needs as $need)
        <article class="mkt-card pad" wire:key="need-{{ $need->id }}">
          <div class="mkt-card-head" style="margin-bottom:.6rem">
            <b>{{ $need->product_wanted }}</b>
            <span class="mkt-badge {{ $need->status->value === 'ouvert' ? 'success' : 'neutral' }}">{{ $need->status->label() }}</span>
          </div>

          <p class="mkt-muted" style="font-size:.84rem;margin:0 0 .4rem">
            {{ number_format((float) $need->quantity, 2, ',', ' ') }} {{ $need->unit->label() }}
            · {{ $need->frequency === 'recurrent' ? 'Récurrent' : 'Ponctuel' }}
          </p>
          <p style="font-size:.86rem;margin:0 0 .8rem">
            <b style="color:var(--mkt-p700)">{{ $need->budget_indicative ? number_format($need->budget_indicative, 0, ',', ' ').' FCFA' : 'Budget à convenir' }}</b>
            <span class="mkt-muted"> · {{ $need->location }}</span>
          </p>
          @if ($need->wanted_date)
            <p class="mkt-muted" style="font-size:.8rem;margin:0 0 .8rem">Souhaité pour le {{ $need->wanted_date->translatedFormat('d F Y') }}</p>
          @endif

          @if ($need->quotes_count > 0)
            <a href="{{ route('learner.buyer.needs.quotes', $need) }}" wire:navigate class="mkt-btn secondary sm">
              {{ $need->quotes_count }} devis reçu{{ $need->quotes_count > 1 ? 's' : '' }} →
            </a>
          @endif

          <div style="display:flex;gap:.5rem;align-items:center;margin-top:.8rem;padding-top:.8rem;border-top:1px solid var(--mkt-border)">
            <div style="flex:1"></div>
            <a href="{{ route('learner.buyer.needs.edit', $need) }}" wire:navigate class="mkt-btn secondary sm" title="Modifier">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 20h4L20 8l-4-4L4 16v4z"/></svg>
            </a>
            <button class="mkt-btn danger sm" wire:click="delete({{ $need->id }})" data-confirm="Supprimer ce besoin ?" title="Supprimer">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M9 7V5h6v2M6 7l1 13h10l1-13"/></svg>
            </button>
          </div>
        </article>
      @endforeach
    </div>

    {{ $needs->links('vendor.pagination.marketplace') }}
  @endif

</div>
