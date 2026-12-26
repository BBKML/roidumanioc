@php
    $o = $cropOrder;
    $unitLabel = \App\Enums\CropUnit::tryFrom($o->requested_unit)?->label() ?? $o->requested_unit;
@endphp
<div class="mkt mkt-embedded" style="display:flex;flex-direction:column;gap:1.4rem">

  <div class="mkt-page-intro">
    <div>
      <h2>{{ $o->product_name }}</h2>
      <p>
        Producteur : <b>{{ $o->producerProfile->business_name }}</b>
        · Acheteur : <b>{{ $o->buyerProfile->company_name ?: 'Acheteur' }}</b>
      </p>
    </div>
    <x-adm.pill :status="$o->status" />
  </div>

  @if ($isViewerAdmin)
    <div class="mkt-card pad-lg" style="border:1px dashed var(--gold);display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
      <p style="margin:0;font-size:.84rem">
        <b>Vue administrateur — lecture seule.</b> Vous consultez cette commande en tant qu'administrateur, sans être ni le producteur ni l'acheteur concerné.
      </p>
      <a class="mkt-btn sm secondary" href="{{ \App\Filament\Resources\CropOrders\CropOrderResource::getUrl(panel: 'admin') }}">← Retour aux commandes</a>
    </div>
  @endif

  @if ($isTerminalNegative)
    <div class="mkt-card pad-lg" style="border-color:var(--danger)">
      <p style="margin:0;font-weight:700;color:var(--danger)">
        Cette commande est {{ $o->status === \App\Enums\CropOrderStatus::Annulee ? 'annulée' : 'refusée' }}.
        @if ($o->status === \App\Enums\CropOrderStatus::Refusee && $o->refusal_reason)
          Motif : {{ $o->refusal_reason }}
        @endif
      </p>
    </div>
  @elseif ($o->status === \App\Enums\CropOrderStatus::Litige)
    <div class="mkt-card pad-lg" style="border-color:var(--danger)">
      <p style="margin:0;font-weight:700;color:var(--danger)">Cette commande fait l'objet d'un litige signalé par l'équipe.</p>
    </div>
  @endif

  <div class="grid g-3">

    {{-- Bloc 1 : Progression + actions du chemin nominal --}}
    <div class="mkt-card pad-lg">
      <div class="mkt-card-head"><h3>Progression</h3></div>
      <div class="stepper">
        @foreach ($steps as $i => $step)
          @php
            // La DERNIÈRE étape (Livrée) ne doit jamais rester "étape actuelle" (cercle vide,
            // pas de coche) une fois réellement atteinte — la commande est terminée, pas "en
            // cours" (bug signalé en usage réel : "5 Livrée" restait affiché comme les étapes
            // pas encore atteintes). is-current n'est possible que pour une étape qui n'est
            // PAS la dernière du parcours.
            $isLastStep = $i === count($steps) - 1;
            $state = $furthestIndex !== null && $i <= $furthestIndex
                ? (($i === $currentIndex && ! $isLastStep) ? 'is-current' : 'is-done')
                : 'upcoming';
          @endphp
          <div class="step {{ $state }}">
            <div class="step-dot">{{ $state === 'is-done' ? '✓' : $i + 1 }}</div>
            <div class="step-line"></div>
            <div class="step-body">
              <b>{{ $step->label() }}</b>
              @if ($state === 'is-current')<span>Étape actuelle</span>@endif
            </div>
          </div>
        @endforeach

        @if ($isTerminalNegative)
          <div class="step is-terminal">
            <div class="step-dot">✕</div>
            <div class="step-body">
              <b>{{ $o->status->label() }}</b>
              <span>{{ $o->updated_at->translatedFormat('d F Y à H\hi') }}</span>
            </div>
          </div>
        @endif
      </div>

      @if ($canAccept || $canRefuse || $canCancel)
        <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-top:1.4rem;padding-top:1.2rem;border-top:1px solid var(--sand)">
          @if ($canAccept)
            <button class="mkt-btn sm" wire:click="accept">Accepter</button>
          @endif
          @if ($canRefuse && ! $showRefuseForm)
            <button type="button" class="mkt-btn sm danger" wire:click="$set('showRefuseForm', true)">Refuser</button>
          @endif
          @if ($canCancel)
            <button class="mkt-btn sm danger" wire:click="cancel" data-confirm="Annuler cette commande ?">Annuler la commande</button>
          @endif
        </div>
      @endif

      @if ($canRefuse && $showRefuseForm)
        <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--sand)">
          <div class="field">
            <label>Motif du refus <span class="muted">(facultatif)</span></label>
            <textarea wire:model="refusalReason" rows="2"></textarea>
            @error('refusalReason') <span class="inline-err">{{ $message }}</span> @enderror
          </div>
          <button class="mkt-btn sm danger" wire:click="refuse">Confirmer le refus</button>
          <button type="button" class="mkt-btn sm secondary" wire:click="$set('showRefuseForm', false)">Annuler</button>
        </div>
      @endif

      @if ($isViewerAdmin && $canDispute)
        <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--sand)">
          @if (! $showDisputeForm)
            <button type="button" class="mkt-btn sm danger" wire:click="$set('showDisputeForm', true)">Signaler un litige</button>
          @else
            <div class="field">
              <label>Motif du litige</label>
              <textarea wire:model="disputeReason" rows="3"></textarea>
              @error('disputeReason') <span class="inline-err">{{ $message }}</span> @enderror
            </div>
            <button class="mkt-btn sm danger" wire:click="markDisputed">Confirmer le litige</button>
            <button type="button" class="mkt-btn sm secondary" wire:click="$set('showDisputeForm', false)">Annuler</button>
          @endif
        </div>
      @endif
    </div>

    {{-- Bloc 2 : Détails de la demande --}}
    <div class="mkt-card pad-lg">
      <x-adm.order-summary
        :product="$o->product_name"
        :quantity="$o->requested_quantity"
        :unit="$unitLabel"
        :price-total="$o->total_amount"
        :zone="$o->delivery_location"
        :producer-name="$o->producerProfile->business_name"
        :buyer-name="$o->buyerProfile->company_name ?: 'Acheteur'"
        :date="$o->desired_date"
      />
      <dl class="kv order-summary-kv" style="margin-top:.8rem">
        <dt>Moyen de paiement</dt>
        <dd>{{ $o->payment_method }}</dd>
        @if ($o->quality_expected)
          <dt>Qualité recherchée</dt>
          <dd>{{ $o->quality_expected }}</dd>
        @endif
      </dl>
      @if ($o->buyer_message)
        <p class="muted" style="font-size:.68rem;text-transform:uppercase;letter-spacing:.06em;font-weight:800;margin-top:1rem">Message de l'acheteur</p>
        <p style="font-size:.86rem;white-space:pre-line">{{ $o->buyer_message }}</p>
      @endif
      @if ($o->delivery_notes)
        <p class="muted" style="font-size:.68rem;text-transform:uppercase;letter-spacing:.06em;font-weight:800;margin-top:1rem">Infos de livraison</p>
        <p style="font-size:.86rem;white-space:pre-line">{{ $o->delivery_notes }}</p>
      @endif
    </div>

    {{-- Bloc 3 : Prix et livraison --}}
    <div class="mkt-card pad-lg">
      <div class="mkt-card-head"><h3>Prix &amp; livraison</h3></div>

      @if ($canSubmitPriceProposal)
        <form wire:submit="submitPriceProposal">
          <p class="muted" style="font-size:.78rem">
            Indiquez le prix total du produit pour cette commande et vos frais de livraison. L'acheteur les verra
            immédiatement et pourra accepter ou refuser.
          </p>
          <div class="field-row">
            <div class="field">
              <label>Prix du produit (FCFA)</label>
              <input type="number" min="1" wire:model="productPriceTotal">
              @error('productPriceTotal') <span class="inline-err">{{ $message }}</span> @enderror
            </div>
            <div class="field">
              <label>Frais de livraison (FCFA)</label>
              <input type="number" min="0" wire:model="deliveryFee">
              @error('deliveryFee') <span class="inline-err">{{ $message }}</span> @enderror
            </div>
          </div>
          <div class="field">
            <label>Précisions <span class="muted">(facultatif)</span></label>
            <textarea wire:model="priceProposalNote" rows="2"></textarea>
            @error('priceProposalNote') <span class="inline-err">{{ $message }}</span> @enderror
          </div>
          <button type="submit" class="mkt-btn">Envoyer le prix à l'acheteur</button>
        </form>
      @endif

      @if ($o->status === \App\Enums\CropOrderStatus::PropositionEnvoyee)
        <dl class="kv order-summary-kv">
          <dt>Prix du produit</dt>
          <dd>{{ number_format((float) $o->product_price_total, 0, ',', ' ') }} FCFA</dd>
          <dt>Frais de livraison</dt>
          <dd>{{ number_format((float) $o->delivery_fee_agreed, 0, ',', ' ') }} FCFA</dd>
          <dt>Total</dt>
          <dd><b>{{ number_format((float) ($o->product_price_total + $o->delivery_fee_agreed), 0, ',', ' ') }} FCFA</b></dd>
          @if ($o->delivery_conditions_note)
            <dt>Note du producteur</dt>
            <dd>{{ $o->delivery_conditions_note }}</dd>
          @endif
        </dl>

        @if ($canAcceptPriceProposal || $canRefusePriceProposal)
          <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-top:1rem">
            @if ($canAcceptPriceProposal)
              <button class="mkt-btn sm" wire:click="acceptPriceProposal" data-confirm="Accepter ce prix et confirmer la commande ?">Accepter</button>
            @endif
            @if ($canRefusePriceProposal)
              <button class="mkt-btn sm danger" wire:click="refusePriceProposal" data-confirm="Refuser ce prix ? Le producteur pourra en proposer un nouveau.">Refuser</button>
            @endif
          </div>
        @else
          <p class="muted" style="font-size:.82rem;margin-top:.6rem">En attente de la réponse de l'acheteur…</p>
        @endif
      @endif

      @if ($o->status === \App\Enums\CropOrderStatus::CommandeConfirmee || $o->status === \App\Enums\CropOrderStatus::Livree)
        <dl class="kv order-summary-kv">
          <dt>Prix du produit</dt>
          <dd>{{ number_format((float) $o->product_price_total, 0, ',', ' ') }} FCFA</dd>
          <dt>Frais de livraison</dt>
          <dd>{{ number_format((float) $o->delivery_fee_agreed, 0, ',', ' ') }} FCFA</dd>
          <dt>Total (définitif)</dt>
          <dd><b>{{ number_format((float) $o->total_amount, 0, ',', ' ') }} FCFA</b></dd>
        </dl>

        <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--sand)">
          @if ($o->status === \App\Enums\CropOrderStatus::CommandeConfirmee)
            <p style="margin:0;font-weight:700">🤝 Livraison organisée directement entre l'acheteur et le producteur.</p>
          @else
            <p style="margin:0;font-weight:700;color:var(--leaf)">✅ Commande livrée.</p>
          @endif

          @if ($whatsappLink)
            <a class="mkt-btn sm secondary" style="margin-top:.8rem" href="{{ $whatsappLink }}" target="_blank" rel="noopener">
              Contacter {{ $o->isBuyer(auth()->user()) ? 'le producteur' : "l'acheteur" }}
            </a>
          @endif

          @if ($canMarkDelivered)
            <div style="margin-top:.8rem">
              <button class="mkt-btn sm" wire:click="markDelivered" data-confirm="Confirmez-vous avoir bien reçu votre commande ?">J'ai reçu ma commande</button>
            </div>
          @endif
        </div>
      @endif
    </div>

  </div>

  @if ($o->total_amount)
    <div class="mkt-card pad-lg">
      <div class="mkt-card-head"><h3>Paiement</h3></div>

      <dl class="kv order-summary-kv">
        <dt>Total commande</dt>
        <dd>{{ number_format($o->total_amount, 0, ',', ' ') }} FCFA</dd>
        <dt>Payé (confirmé)</dt>
        <dd>{{ number_format($amountPaid, 0, ',', ' ') }} FCFA</dd>
        <dt>Restant</dt>
        <dd><b>{{ number_format($amountRemaining, 0, ',', ' ') }} FCFA</b></dd>
      </dl>

      @if ($payments->isNotEmpty())
        <ul class="cr-history reset" style="margin-top:.8rem">
          @foreach ($payments as $payment)
            <li>
              <span>
                {{ number_format($payment->amount_declared, 0, ',', ' ') }} FCFA · {{ $payment->method }}
                <x-adm.pill :status="$payment->status" />
                @if ($payment->note)
                  <br><span class="muted" style="font-size:.8rem">{{ $payment->note }}</span>
                @endif
              </span>
              <time>{{ $payment->created_at->translatedFormat('d/m/Y H:i') }}</time>
            </li>
          @endforeach
        </ul>
      @else
        <p class="muted" style="font-size:.84rem;margin-top:.6rem">Aucun paiement déclaré pour l'instant.</p>
      @endif

      @if ($canDeclarePayment)
        <form wire:submit="declarePayment" style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--sand)">
          <div class="field-row">
            <div class="field">
              <label>Montant payé (FCFA)</label>
              <input type="number" min="1" wire:model="amountDeclared">
              @error('amountDeclared') <span class="inline-err">{{ $message }}</span> @enderror
            </div>
            <div class="field">
              <label>Moyen de paiement</label>
              <input type="text" wire:model="paymentMethod" placeholder="Ex. Mobile Money, espèces, virement">
              @error('paymentMethod') <span class="inline-err">{{ $message }}</span> @enderror
            </div>
          </div>
          <div class="field">
            <label>Précisions <span class="muted">(facultatif)</span></label>
            <textarea wire:model="paymentNote" rows="2" placeholder="Référence de transaction, contexte…"></textarea>
            @error('paymentNote') <span class="inline-err">{{ $message }}</span> @enderror
          </div>
          <p class="muted" style="font-size:.76rem">
            Cette déclaration ne constitue pas une preuve bancaire automatique — c'est au producteur de vérifier la réception réelle avant de confirmer.
          </p>
          <button type="submit" class="mkt-btn sm">Déclarer le paiement</button>
        </form>
      @endif

      @if ($canRespondToPayment)
        <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--sand)">
          <p class="muted" style="font-size:.76rem;font-weight:700">
            ⚠️ Cette confirmation ne constitue pas une preuve bancaire automatique. Vérifiez la réception réelle des fonds avant de confirmer.
          </p>
          <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-top:.6rem">
            <button class="mkt-btn sm" wire:click="confirmPayment" data-confirm="Confirmez-vous avoir bien reçu ce paiement ?">J'ai vérifié, confirmer</button>
            @if (! $showContestForm)
              <button type="button" class="mkt-btn sm danger" wire:click="$set('showContestForm', true)">Contester</button>
            @endif
          </div>
          @if ($showContestForm)
            <div class="field" style="margin-top:.8rem">
              <label>Pourquoi contestez-vous cette déclaration ?</label>
              <textarea wire:model="contestReason" rows="3"></textarea>
              @error('contestReason') <span class="inline-err">{{ $message }}</span> @enderror
            </div>
            <button class="mkt-btn sm danger" wire:click="contestPayment">Confirmer la contestation</button>
            <button type="button" class="mkt-btn sm secondary" wire:click="$set('showContestForm', false)">Annuler</button>
          @endif
        </div>
      @endif
    </div>
  @endif

  @if ($o->status === \App\Enums\CropOrderStatus::Livree)
    <livewire:connect.review-form :subject="$o" :key="'review-crop-order-'.$o->id" />
  @endif

  @if ($activities->isNotEmpty())
    <div class="mkt-card pad-lg">
      <div class="mkt-card-head"><h3>Historique</h3></div>
      <ul class="cr-history reset">
        @foreach ($activities as $activity)
          @php $newStatus = $activity->properties['attributes']['status'] ?? null; @endphp
          <li>
            <span>
              @if ($activity->event === 'created')
                Commande créée
              @elseif ($newStatus)
                {{-- tryFrom, pas from() : une commande passée par un statut du parcours
                     admin-médié désormais retiré (ex. en_attente_validation_admin, cf. la
                     simplification du parcours) garde cette valeur telle quelle dans son
                     historique figé (spatie/activitylog), jamais réécrite par la migration
                     de données qui n'a remappé que le statut COURANT des commandes — un
                     ::from() strict ici faisait planter la page (ValueError) sur toute
                     commande ayant un jour transité par l'un de ces statuts. --}}
                @php $historicalStatus = \App\Enums\CropOrderStatus::tryFrom($newStatus); @endphp
                Statut : {{ $historicalStatus?->label() ?? \Illuminate\Support\Str::of($newStatus)->replace('_', ' ')->ucfirst() }}
              @else
                Mise à jour
              @endif
            </span>
            <time>{{ $activity->created_at->translatedFormat('d/m/Y H:i') }}</time>
          </li>
        @endforeach
      </ul>
    </div>
  @endif

</div>
