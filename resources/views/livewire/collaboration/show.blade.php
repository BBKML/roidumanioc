@php
    $c = $collaboration;
@endphp
<div class="mkt mkt-embedded" style="display:flex;flex-direction:column;gap:1.4rem">

  <div class="mkt-page-intro">
    <div>
      <h2>{{ $c->agreed_product }}</h2>
      <p>
        Producteur : <b>{{ $c->producerProfile->business_name }}</b>
        · Acheteur : <b>{{ $c->buyerProfile->company_name ?: 'Acheteur' }}</b>
      </p>
    </div>
    <x-adm.pill :status="$c->status" />
  </div>

  @if ($isViewerAdmin)
    <div class="mkt-card pad-lg" style="border:1px dashed var(--gold);display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
      <p style="margin:0;font-size:.84rem">
        <b>Vue administrateur — lecture seule.</b> Vous consultez cette collaboration en tant qu'administrateur, sans être producteur ni acheteur ici. Vous pouvez uniquement signaler un litige.
      </p>
      <a class="mkt-btn sm secondary" href="{{ \App\Filament\Resources\Collaborations\CollaborationResource::getUrl(panel: 'admin') }}">← Retour aux collaborations</a>
    </div>
  @endif

  @if ($c->status->value === 'litige')
    <div class="mkt-card pad-lg" style="border-color:var(--danger)">
      <p style="margin:0;font-weight:700;color:var(--danger)">Cette collaboration fait l'objet d'un litige signalé par l'équipe.</p>
    </div>
  @elseif ($c->status->value === 'annulee')
    <div class="mkt-card pad-lg" style="border-color:var(--danger)">
      <p style="margin:0;font-weight:700;color:var(--danger)">Cette collaboration a été annulée.</p>
    </div>
  @endif

  <div class="mkt-card pad-lg">
    <div class="mkt-card-head"><h3>Progression</h3></div>
    <div class="stepper">
      @foreach ($steps as $i => $step)
        @php
          // Même correctif que CropOrder\Show (bug signalé en usage réel) : la DERNIÈRE
          // étape (Terminée) ne doit jamais rester "étape actuelle" une fois réellement
          // atteinte — is-current n'est possible que pour une étape qui n'est pas la
          // dernière du parcours.
          $isLastStep = $i === count($steps) - 1;
          $state = $currentIndex !== null && $i <= $currentIndex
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
    </div>
  </div>

  <div class="grid">

    {{-- Accord — résumé de commande façon document plutôt qu'un simple
         paragraphe (imprimable : c'est l'écran qui fait foi une fois la collaboration
         confirmée). --}}
    <div class="mkt-card pad-lg">
      <x-adm.order-summary
        :product="$c->agreed_product"
        :quantity="$c->agreed_quantity"
        :unit="\App\Enums\CropUnit::from($c->agreed_unit)->label()"
        :price-total="$c->agreed_price_total"
        :producer-name="$c->producerProfile->business_name"
        :buyer-name="$c->buyerProfile->company_name ?: 'Acheteur'"
        :status="$c->status"
        :date="$c->started_at"
        :printable="true"
      />
      @if ($c->terms_note)
        <p class="muted" style="font-size:.68rem;text-transform:uppercase;letter-spacing:.06em;font-weight:800;margin-top:1rem">Ce qui a été convenu</p>
        <p style="font-size:.86rem;white-space:pre-line">{{ $c->terms_note }}</p>
      @endif

      <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-top:1rem">
        @if ($whatsappUrl)
          <a class="mkt-btn" href="{{ $whatsappUrl }}" target="_blank" rel="noopener">Écrire sur WhatsApp (paiement et livraison)</a>
        @endif
        @if ($canMarkReceived)
          <button class="mkt-btn" wire:click="markReceived" data-confirm="Confirmez-vous avoir bien reçu la marchandise ?">J'ai bien reçu la marchandise</button>
        @endif
        @if ($canCancel)
          <button class="mkt-btn danger" wire:click="cancel" data-confirm="Annuler cet accord ?">Annuler l'accord</button>
        @endif
      </div>

      @if ($isViewerAdmin && $canDispute)
        <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--sand)">
          @if (! $showDisputeForm)
            <button type="button" class="mkt-btn danger" wire:click="$set('showDisputeForm', true)">Signaler un litige</button>
          @else
            <div class="field">
              <label>Motif du litige</label>
              <textarea wire:model="disputeReason" rows="3"></textarea>
              @error('disputeReason') <span class="inline-err">{{ $message }}</span> @enderror
            </div>
            <button class="mkt-btn danger" wire:click="markDisputed">Confirmer le litige</button>
            <button type="button" class="mkt-btn secondary" wire:click="$set('showDisputeForm', false)">Annuler</button>
          @endif
        </div>
      @endif
    </div>

  </div>

  @if ($c->status->value === 'terminee')
    <livewire:connect.review-form :subject="$c" :key="'review-collaboration-'.$c->id" />
  @endif

</div>
