<div class="mkt mkt-embedded cat" style="display:flex;flex-direction:column;gap:1.3rem">

  <div class="mkt-page-intro">
    <div>
      <h2>Formations</h2>
      <p>Suivez vos formations à votre rythme. Les formations gratuites s'ouvrent immédiatement ; les formations payantes, dès que votre paiement est vérifié.</p>
    </div>
  </div>

  <div class="cat-tabs" role="tablist">
    <button type="button" role="tab" @class(['on' => $activeTab === 'mes-formations']) aria-selected="{{ $activeTab === 'mes-formations' ? 'true' : 'false' }}" wire:click="$set('tab', 'mes-formations')">
      Mes formations <span>{{ $mine->count() }}</span>
    </button>
    <button type="button" role="tab" @class(['on' => $activeTab === 'explorer']) aria-selected="{{ $activeTab === 'explorer' ? 'true' : 'false' }}" wire:click="$set('tab', 'explorer')">
      Explorer <span>{{ $explore->count() }}</span>
    </button>
  </div>

  @if ($activeTab === 'mes-formations')
    <div class="cat-grid">
      @forelse ($mine as $f)
        @php $pct = $f->progress['pct']; @endphp
        <article class="cat-card" wire:key="mine-{{ $f->id }}">
          <a class="cat-cover" href="{{ route('learner.course', $f) }}" wire:navigate>
            @if ($f->imageUrl())<img src="{{ $f->imageUrl() }}" alt="" loading="lazy">@endif
            @if ($pct >= 100)<span class="cat-flag is-done">Terminée ✓</span>@endif
          </a>
          <div class="cat-body">
            <span class="cat-cat">{{ $f->category }}</span>
            <h3>{{ $f->title }}</h3>
            <div class="cv-progress">
              <div class="cv-progress-bar"><i style="width:{{ $pct }}%"></i></div>
              <span><b>{{ $pct }} %</b> · {{ $f->progress['done'] }}/{{ $f->progress['total'] }}</span>
            </div>
            @if ($f->resume && $pct < 100)
              <p class="cat-next">À suivre : <b>{{ $f->resume->title }}</b></p>
            @endif
            <div class="cat-actions">
              <a class="mkt-btn block" href="{{ route('learner.course', $f) }}{{ $f->resume ? '?lecon='.$f->resume->id : '' }}" wire:navigate>
                {{ $f->progress['done'] === 0 ? 'Commencer' : ($pct >= 100 ? 'Revoir' : 'Continuer') }}
              </a>
              @if (isset($certificates[$f->id]))
                <a class="mkt-btn secondary block" href="{{ route('certificates.show', $certificates[$f->id]) }}" target="_blank" rel="noopener">🏆 Certificat</a>
              @endif
            </div>
          </div>
        </article>
      @empty
        <div class="mkt-card cat-empty">
          <p><b>Vous ne suivez encore aucune formation.</b></p>
          <p class="muted">Parcourez le catalogue pour commencer — certaines formations sont gratuites.</p>
          <button class="mkt-btn" wire:click="$set('tab', 'explorer')">Explorer les formations</button>
        </div>
      @endforelse
    </div>
  @else
    <div class="cat-grid">
      @forelse ($explore as $f)
        <article class="cat-card" wire:key="exp-{{ $f->id }}">
          <a class="cat-cover" href="{{ route('formations.show', $f) }}" target="_blank" rel="noopener" title="Voir la présentation complète">
            @if ($f->imageUrl())<img src="{{ $f->imageUrl() }}" alt="" loading="lazy">@endif
            <span @class(['cat-flag', 'is-free' => $f->isFree()])>{{ $f->isFree() ? 'Gratuit' : number_format($f->price, 0, ',', ' ').' FCFA' }}</span>
          </a>
          <div class="cat-body">
            <span class="cat-cat">{{ $f->category }}</span>
            <h3>{{ $f->title }}</h3>
            <p class="muted cat-desc">{{ $f->subtitle ?: \Illuminate\Support\Str::limit($f->description, 120) }}</p>
            <p class="cat-meta">{{ $f->lessons_count }} leçon{{ $f->lessons_count > 1 ? 's' : '' }}@if ($f->duration_label) · {{ $f->duration_label }}@endif @if ($f->certificate_enabled) · 🏆 certificat @endif</p>
            <div class="cat-actions">
              @if ($f->is_pending)
                <button class="mkt-btn secondary block" disabled>Paiement en vérification…</button>
              @elseif ($f->isFree())
                <button class="mkt-btn block" wire:click="enrollFree({{ $f->id }})">Commencer gratuitement</button>
              @else
                <button class="mkt-btn block" wire:click="buy({{ $f->id }})">Obtenir l'accès · {{ number_format($f->price, 0, ',', ' ') }} FCFA</button>
              @endif
              <a class="link-btn" href="{{ route('formations.show', $f) }}" target="_blank" rel="noopener">Voir le programme →</a>
            </div>
          </div>
        </article>
      @empty
        <div class="mkt-card cat-empty">
          <p><b>Vous suivez déjà toutes nos formations publiées.</b></p>
          <p class="muted">De nouvelles formations arrivent régulièrement.</p>
        </div>
      @endforelse
    </div>
  @endif

</div>
