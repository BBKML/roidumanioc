<div class="mkt mkt-embedded" style="display:flex;flex-direction:column;gap:1.4rem">

  <div class="mkt-page-intro">
    <div>
      <h2>Prospects</h2>
      <p>Inscrits via vos <a href="{{ route('admin.registration-forms') }}" wire:navigate>formulaires publics</a>
        (réseaux sociaux). Suivez-les jusqu'à l'inscription confirmée.</p>
    </div>
    <div style="display:flex;gap:.6rem;flex-wrap:wrap">
      <a class="mkt-btn secondary" href="{{ route('admin.registration-leads.export', array_filter(['form' => $formId, 'status' => $filter, 'search' => $search])) }}">
        <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 4v12M6 10l6 6 6-6M4 20h16"/></svg>
        Exporter (CSV)
      </a>
      <button class="mkt-btn secondary" wire:click="openImport">
        <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg>
        Importer une liste
      </button>
    </div>
  </div>

  {{-- Bannière d'attention (maquette fournie, couleurs adaptées à la palette du site) —
       masquée s'il n'y a aucun nouveau prospect (jamais un badge/bandeau à 0, même doctrine
       que l'indicateur communauté de l'accueil). Affiche toujours le compte des NOUVEAUX,
       peu importe l'onglet actif ci-dessous : c'est le chiffre qui appelle une action. --}}
  @if ($counts['nouveau'] > 0)
    <div class="lead-banner">
      <div class="lead-banner-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.1 2.7 3 6 3s6-1.9 6-3v-5"/></svg>
      </div>
      <div class="lead-banner-text">
        <h3>Nouveaux candidats</h3>
        <p>{{ $counts['nouveau'] }} personne{{ $counts['nouveau'] > 1 ? 's ont' : ' a' }} récemment manifesté {{ $counts['nouveau'] > 1 ? 'leur' : 'son' }} intérêt</p>
      </div>
      <span class="pill"><span class="dot"></span>Nouveau {{ $counts['nouveau'] }}</span>
    </div>
  @endif

  <div style="display:flex;gap:.8rem;flex-wrap:wrap;align-items:center">
    <label class="search" style="background:var(--paper)">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input type="search" wire:model.live.debounce.300ms="search" placeholder="Nom, e-mail, téléphone…">
    </label>
    <select wire:model.live="formId" style="max-width:220px">
      <option value="">Tous les formulaires</option>
      @foreach ($forms as $form)
        <option value="{{ $form->id }}">{{ $form->title }}</option>
      @endforeach
    </select>
    <div class="tabs">
      <button class="{{ $filter === 'nouveau' ? 'on' : '' }}" wire:click="setFilter('nouveau')">Nouveaux ({{ $counts['nouveau'] }})</button>
      <button class="{{ $filter === 'contacte' ? 'on' : '' }}" wire:click="setFilter('contacte')">Contactés ({{ $counts['contacte'] }})</button>
      <button class="{{ $filter === 'inscrit' ? 'on' : '' }}" wire:click="setFilter('inscrit')">Inscrits ({{ $counts['inscrit'] }})</button>
      <button class="{{ $filter === 'abandonne' ? 'on' : '' }}" wire:click="setFilter('abandonne')">Abandonnés ({{ $counts['abandonne'] }})</button>
      <button class="{{ $filter === 'tous' ? 'on' : '' }}" wire:click="setFilter('tous')">Tous</button>
    </div>
    <x-adm.loading-note target="search,setFilter,formId" />
  </div>

  <div class="mkt-card">
    @forelse ($leads as $lead)
      <div class="lead-item" wire:key="lead-{{ $lead->id }}">
        <button class="lead-row-btn" wire:click="open({{ $lead->id }})">
          <div class="lead-row">
            <div class="lead-avatar lead-avatar-{{ $loop->index % 5 }}">
              {{ mb_strtoupper(mb_substr($lead->first_name, 0, 1).mb_substr($lead->last_name, 0, 1)) }}
              @if ($lead->status->value === 'nouveau')<span class="lead-avatar-dot" aria-hidden="true"></span>@endif
            </div>
            <div class="lead-identity">
              <b>{{ $lead->fullName() }}</b>
              <div class="lead-contact">
                <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.362 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.338 1.85.573 2.81.7A2 2 0 0 1 22 16.92Z"/></svg>{{ $lead->phone_1 }}</span>
                <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16v16H4V4Z"/><path d="m22 6-10 7L2 6"/></svg>{{ $lead->email ?: '—' }}</span>
              </div>
            </div>
            <div class="lead-campaign">
              <span class="lead-campaign-pill">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.1 2.7 3 6 3s6-1.9 6-3v-5"/></svg>
                {{ $lead->registrationForm->title }}
              </span>
              @if ($lead->registrationForm->subtitle)
                <span class="lead-campaign-sub">{{ $lead->registrationForm->subtitle }}</span>
              @endif
            </div>
            <div class="lead-meta">
              <span class="lead-time">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
                {{ $lead->created_at->diffForHumans() }}
              </span>
              <x-adm.pill :status="$lead->status" />
              <svg class="lead-chevron {{ $openId === $lead->id ? 'is-open' : '' }}" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
            </div>
          </div>
        </button>

        @if ($openId === $lead->id)
          <div style="padding:0 1.3rem 1.1rem">
            <div class="table-wrap" style="border:none">
              <table style="font-size:.85rem">
                <tbody>
                  <tr><td class="muted">Genre</td><td>{{ $lead->gender ?: '—' }}</td></tr>
                  <tr><td class="muted">Statut / fonction</td><td>{{ $lead->profession ?: '—' }}</td></tr>
                  <tr><td class="muted">Niveau d'expérience</td><td>{{ $lead->experience_level ?: '—' }}</td></tr>
                  <tr><td class="muted">Tranche d'âge</td><td>{{ $lead->age_range ?: '—' }}</td></tr>
                  <tr><td class="muted">Entreprise / organisation</td><td>{{ $lead->company ?: '—' }}</td></tr>
                  <tr><td class="muted">Ville et pays</td><td>{{ $lead->city_country ?: '—' }}</td></tr>
                  <tr><td class="muted">Téléphone 2</td><td>{{ $lead->phone_2 ?: '—' }}</td></tr>
                  <tr><td class="muted">WhatsApp</td><td>{{ $lead->whatsapp ?: '—' }}</td></tr>
                  <tr><td class="muted">Indicatif pays</td><td>{{ $lead->country_code ?: '—' }}</td></tr>
                  <tr><td class="muted">Motivation(s)</td><td>{{ $lead->motivations ?: '—' }}</td></tr>
                  <tr><td class="muted">Attentes</td><td>{{ $lead->expectations ?: '—' }}</td></tr>
                  <tr><td class="muted">Informé par</td><td>{{ $lead->how_heard ?: '—' }}</td></tr>
                  <tr><td class="muted">Paiement souhaité</td><td>{{ $lead->payment_method ?: '—' }}@if($lead->payment_frequency) · {{ $lead->payment_frequency }}@endif</td></tr>
                </tbody>
              </table>
            </div>

            <div class="row-actions" style="justify-content:flex-start;margin:1rem 0">
              @if ($lead->mailtoLink())
                <a class="mkt-btn sm secondary" href="{{ $lead->mailtoLink() }}">Écrire un e-mail</a>
              @endif
              @if ($lead->whatsappLink())
                <a class="mkt-btn sm secondary" href="{{ $lead->whatsappLink() }}" target="_blank" rel="noopener">WhatsApp</a>
              @endif
              @if ($lead->status->value !== 'contacte')
                <button class="mkt-btn sm" wire:click="markContacted({{ $lead->id }})">Marquer contacté</button>
              @endif
              @if ($lead->status->value !== 'inscrit')
                <button class="mkt-btn sm" wire:click="markEnrolled({{ $lead->id }})">Marquer inscrit</button>
              @endif
              @if ($lead->status->value !== 'abandonne')
                <button class="mkt-btn sm danger" wire:click="markAbandoned({{ $lead->id }})" data-confirm="Marquer ce prospect comme abandonné ?">Abandonné</button>
              @else
                <button class="mkt-btn sm secondary" wire:click="reopen({{ $lead->id }})">Rouvrir</button>
              @endif
              <button class="iact danger" wire:click="delete({{ $lead->id }})" data-confirm="Supprimer définitivement ce prospect ?" title="Supprimer">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M9 7V5h6v2M6 7l1 13h10l1-13"/></svg>
              </button>
            </div>

            <div class="field" style="margin:0">
              <label>Note interne</label>
              <textarea wire:model="note" rows="2" placeholder="Suivi, contexte…"></textarea>
            </div>
            <button class="mkt-btn sm secondary" style="margin-top:.4rem" wire:click="saveNote({{ $lead->id }})">Enregistrer la note</button>

            @if ($lead->handledBy)
              <p class="muted" style="font-size:.76rem;margin:.8rem 0 0">Suivi par {{ $lead->handledBy->name }} le {{ $lead->handled_at?->format('d/m/Y H:i') }}</p>
            @endif
          </div>
        @endif
      </div>
    @empty
      <div class="empty" style="padding:1.6rem"><p>Aucun prospect dans cette vue.</p></div>
    @endforelse
  </div>

  {{ $leads->links() }}

  <x-adm.modal :show="$showImport" title="Importer une liste de prospects" close="$set('showImport', false)">
    <form wire:submit="import" id="import-leads-form">
      <div class="field">
        <label>Campagne</label>
        <select wire:model="importFormId">
          <option value="">— Choisir —</option>
          @foreach ($forms as $form)
            <option value="{{ $form->id }}">{{ $form->title }}</option>
          @endforeach
        </select>
        @error('importFormId') <span class="inline-err">{{ $message }}</span> @enderror
      </div>
      <div class="field">
        <label>Fichier CSV</label>
        <input type="file" wire:model="importFile" accept=".csv,text/csv">
        <div wire:loading wire:target="importFile" class="muted" style="font-size:.78rem">Téléversement…</div>
        @error('importFile') <span class="inline-err">{{ $message }}</span> @enderror
        <p class="muted" style="font-size:.78rem;margin-top:.4rem">
          Colonnes reconnues : genre, nom, prenoms, email, telephone, whatsapp, profession,
          tranche_age, ville_pays, entreprise, moyen_paiement. Nom, prénoms et téléphone sont
          obligatoires — les autres colonnes sont facultatives.
          <a href="{{ route('admin.registration-leads.template') }}">Télécharger un modèle</a>.
        </p>
      </div>
    </form>

    @if ($importResult)
      <div class="mkt-card" style="margin-top:1rem">
        <p>
          <b>{{ $importResult['created'] }}</b> prospect(s) importé(s)
          @if ($importResult['duplicates'])
            , <b>{{ $importResult['duplicates'] }}</b> déjà inscrit(s) ignoré(s)
          @endif
          .
        </p>
        @if (count($importResult['errors']))
          <p class="muted" style="font-size:.82rem;margin-top:.6rem">Lignes ignorées :</p>
          <ul style="font-size:.82rem;margin:.3rem 0 0 1.1rem">
            @foreach ($importResult['errors'] as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        @endif
      </div>
    @endif

    <x-slot:footer>
      <button type="button" class="mkt-btn secondary" wire:click="$set('showImport', false)">Fermer</button>
      <button type="submit" form="import-leads-form" class="mkt-btn" wire:loading.attr="disabled" wire:target="import,importFile">Importer</button>
    </x-slot:footer>
  </x-adm.modal>

</div>
