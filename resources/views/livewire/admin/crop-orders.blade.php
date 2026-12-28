<div class="mkt mkt-embedded" style="display:flex;flex-direction:column;gap:1.4rem">

  <div class="mkt-page-intro">
    <div>
      <h2>Commandes producteur</h2>
      <p>{{ $counts['tous'] }} commande(s) au total · {{ $counts['litige'] }} en litige. Supervision en lecture seule — chaque commande est pilotée directement par le producteur et l'acheteur (prix, livraison, paiement), l'admin n'intervient qu'en cas de litige signalé.</p>
    </div>
  </div>

  <div class="tabs">
    <button class="{{ $filter === 'litige' ? 'on' : '' }}" wire:click="$set('filter', 'litige')">Litiges ({{ $counts['litige'] }})</button>
    <button class="{{ $filter === 'tous' ? 'on' : '' }}" wire:click="$set('filter', 'tous')">Toutes</button>
    @foreach ($statuses as $s)
      @if ($s->value !== 'litige')
        <button class="{{ $filter === $s->value ? 'on' : '' }}" wire:click="$set('filter', '{{ $s->value }}')">{{ $s->label() }}</button>
      @endif
    @endforeach
  </div>
  <x-adm.loading-note target="filter" />

  <div class="table-wrap stack-mobile">
    <table>
      <thead><tr><th>Produit</th><th>Producteur</th><th>Acheteur</th><th>Total</th><th>Statut</th><th></th></tr></thead>
      <tbody>
        @forelse ($orders as $o)
          <tr class="row" wire:key="admin-crop-order-{{ $o->id }}">
            <td class="card-title">{{ $o->product_name }}</td>
            <td class="muted" data-label="Producteur">{{ $o->producerProfile->business_name }}</td>
            <td class="muted" data-label="Acheteur">{{ $o->buyerProfile->company_name ?: 'Acheteur' }}</td>
            <td class="muted" data-label="Total">{{ $o->total_amount ? number_format($o->total_amount, 0, ',', ' ').' FCFA' : 'À convenir' }}</td>
            <td data-label="Statut"><x-adm.pill :status="$o->status" /></td>
            <td class="card-actions">
              <div class="icon-actions">
                <a class="iact" href="{{ route('learner.crop-orders.show', $o) }}" wire:navigate title="Voir la commande">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>
                </a>
                @if ($o->status->value === 'litige')
                  <button class="mkt-btn sm" wire:click="startResolving({{ $o->id }})">Résoudre</button>
                @endif
              </div>
            </td>
          </tr>
          @if ($resolvingId === $o->id)
            <tr wire:key="resolve-{{ $o->id }}">
              <td colspan="6">
                <div class="mkt-card pad-lg" style="border-color:var(--leaf)">
                  <div class="field">
                    <label>Résolution du litige — {{ $o->product_name }}</label>
                    <textarea wire:model="resolution" rows="3" placeholder="Ce qui a été convenu / constaté…"></textarea>
                    @error('resolution') <span class="inline-err">{{ $message }}</span> @enderror
                  </div>
                  <div style="display:flex;gap:.6rem">
                    <button class="mkt-btn" wire:click="resolveDispute" data-confirm="Résoudre ce litige et faire reprendre la commande à son cours ?">Confirmer la résolution</button>
                    <button type="button" class="mkt-btn secondary" wire:click="cancelResolving">Annuler</button>
                  </div>
                </div>
              </td>
            </tr>
          @endif
        @empty
          <tr><td colspan="6"><div class="empty"><p>
            @switch($filter)
              @case('litige') Aucun litige en cours — tout se passe bien entre les parties. @break
              @case('tous') Aucune commande pour le moment. @break
              {{-- tryFrom, pas from() : un lien admin bookmarké sur un ancien statut retiré
                   par la simplification du parcours (ex. ?filter=en_attente_validation_admin)
                   ne doit jamais faire planter la page, même s'il ne matchera plus jamais
                   aucune ligne. --}}
              @default Aucune commande au statut « {{ \App\Enums\CropOrderStatus::tryFrom($filter)?->label() ?? $filter }} » pour le moment.
            @endswitch
          </p></div></td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{ $orders->links() }}

</div>
