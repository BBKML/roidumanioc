<div class="mkt mkt-embedded">

  <div class="mkt-card-head">
    <div>
      <h2 class="mkt-h2">Devis reçus — {{ $need->product_wanted }}</h2>
      <p class="mkt-muted" style="font-size:.86rem;margin-top:.3rem">Comparez les propositions des producteurs qui ont répondu à ce besoin, puis ouvrez un fil pour négocier ou conclure.</p>
    </div>
    <a href="{{ route('learner.buyer.needs') }}" wire:navigate class="mkt-btn secondary sm">← Mes besoins</a>
  </div>

  @if ($quotes->isEmpty())
    <div class="mkt-card pad-lg mkt-empty">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4v16l7-2 7 2V4l-7 2-7-2z"/></svg>
      <p><b>Aucun producteur n'a encore répondu à ce besoin.</b></p>
      <p class="mkt-subtle">Votre besoin reste visible sur le catalogue public tant qu'il est ouvert.</p>
    </div>
  @else
    <div class="mkt-table-wrap">
      <table class="mkt-table">
        <thead><tr><th>Producteur</th><th>Quantité proposée</th><th>Prix proposé</th><th>Statut</th><th></th></tr></thead>
        <tbody>
          @foreach ($quotes as $quote)
            @php $r = $quote['request']; @endphp
            <tr wire:key="quote-{{ $r->id }}">
              <td><b>{{ $r->producerProfile->business_name }}</b></td>
              <td class="mkt-mono">
                {{ $quote['quantity'] !== null ? number_format((float) $quote['quantity'], 2, ',', ' ').' '.(\App\Enums\CropUnit::tryFrom($quote['unit'])?->label() ?? $quote['unit']) : '—' }}
              </td>
              <td class="mkt-mono">
                {{ $quote['priceTotal'] !== null ? number_format($quote['priceTotal'], 0, ',', ' ').' FCFA' : 'À convenir' }}
              </td>
              <td><span class="mkt-badge">{{ $r->status->label() }}</span></td>
              <td style="text-align:right"><a href="{{ route('learner.requests.show', $r) }}" wire:navigate class="mkt-btn secondary sm">Voir le fil</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif

</div>
