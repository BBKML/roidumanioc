<div class="mkt mkt-embedded">

  <div class="mkt-card-head">
    <div>
      <h2 class="mkt-h2">Mes demandes</h2>
      <p class="mkt-muted" style="font-size:.86rem;margin-top:.3rem">Les demandes de mise en relation reçues ou envoyées à propos de vos besoins.</p>
    </div>
  </div>

  <div class="mkt-chips">
    <button type="button" class="mkt-chip {{ $filter === 'tous' ? 'on' : '' }}" wire:click="$set('filter', 'tous')">Toutes</button>
    @foreach ($statuses as $s)
      <button type="button" class="mkt-chip {{ $filter === $s->value ? 'on' : '' }}" wire:click="$set('filter', '{{ $s->value }}')">{{ $s->label() }}</button>
    @endforeach
  </div>
  <x-adm.loading-note target="filter" />

  <div class="mkt-table-wrap">
    <table class="mkt-table">
      <thead><tr><th>Objet</th><th>Producteur</th><th>Statut</th><th></th></tr></thead>
      <tbody>
        @forelse ($requests as $r)
          <tr wire:key="req-{{ $r->id }}">
            <td>{{ $r->buyerNeed->product_wanted ?? $r->cropOffer?->product_name }}</td>
            <td class="mkt-muted">{{ $r->producerProfile->business_name }}</td>
            <td><span class="mkt-badge">{{ $r->status->label() }}</span></td>
            <td style="text-align:right">
              <a href="{{ route('learner.requests.show', $r) }}" wire:navigate class="mkt-btn secondary sm">Voir →</a>
            </td>
          </tr>
        @empty
          <tr><td colspan="4"><div class="mkt-empty"><p>Aucune demande pour l'instant.</p></div></td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{ $requests->links('vendor.pagination.marketplace') }}

</div>
