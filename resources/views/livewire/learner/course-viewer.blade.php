{{-- Lecteur de cours (façon systeme.io). Tout le contenu d'apprenant/admin passe par {{ }} ;
     le contenu riche d'une leçon passe par RichText::toHtml() (assaini). --}}
@php
  $lessons = $curriculum->lessons();
  $u = auth()->user();
  $isPreview = $u->isAdmin();
@endphp

<div class="mkt mkt-embedded cv" x-data="{ menu: false }">

  {{-- En-tête : retour, titre, progression --}}
  <header class="cv-head">
    <div class="cv-head-main">
      <a class="link-btn" href="{{ route('learner.catalog') }}" wire:navigate>← Mes formations</a>
      <h2>{{ $formation->title }}</h2>
      <div class="cv-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress['pct'] }}" aria-label="Progression">
        <div class="cv-progress-bar"><i style="width:{{ $progress['pct'] }}%"></i></div>
        <span><b>{{ $progress['pct'] }} %</b> · {{ $progress['done'] }}/{{ $progress['total'] }} leçons terminées</span>
      </div>
    </div>
    <button type="button" class="mkt-btn secondary cv-menu-btn" x-on:click="menu = ! menu" x-bind:aria-expanded="menu">
      <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
      Programme
    </button>
  </header>

  @if ($isPreview)
    <div class="cv-banner is-info">
      <b>Aperçu administrateur</b> — tous les verrous sont levés pour vous. Les apprenants voient les ouvertures programmées et l'accès séquentiel.
    </div>
  @endif

  @if ($isComplete && $progress['total'] > 0)
    <div class="cv-banner is-success">
      <span class="cv-banner-ic">🏆</span>
      <div>
        <b>Félicitations, vous avez terminé cette formation !</b>
        @if ($certificate)
          <span>Votre certificat de réussite est disponible.</span>
        @endif
      </div>
      @if ($certificate)
        <a class="mkt-btn" href="{{ route('certificates.show', $certificate) }}" target="_blank" rel="noopener">Voir mon certificat</a>
      @endif
    </div>
  @endif

  @if ($lessons->isEmpty())
    <div class="mkt-card"><div class="empty"><p>Le programme de cette formation est en cours de préparation. Revenez bientôt !</p></div></div>
  @else
    <div class="cv-layout">

      {{-- ---------------- Programme ---------------- --}}
      <aside class="cv-side" x-bind:class="menu ? 'is-open' : ''">
        @foreach ($curriculum->modules() as $mIndex => $module)
          @continue($module->lessons->isEmpty())
          @php $moduleDone = $module->lessons->filter(fn ($l) => $curriculum->isDone($l))->count(); @endphp
          <div class="cv-module" x-data="{ open: {{ $module->lessons->contains('id', $current?->id) || $mIndex === 0 ? 'true' : 'false' }} }" wire:key="cvm-{{ $module->id }}">
            @if ($formation->show_module_titles)
              <button type="button" class="cv-module-head" x-on:click="open = ! open" x-bind:aria-expanded="open">
                <span>
                  <small>Module {{ $loop->iteration }}</small>
                  {{ $module->title }}
                </span>
                <span class="cv-module-count">{{ $moduleDone }}/{{ $module->lessons->count() }}</span>
                <svg class="ic cv-chev" x-bind:class="open ? 'is-open' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m6 9 6 6 6-6"/></svg>
              </button>
            @endif
            <ol class="cv-lessons" @if ($formation->show_module_titles) x-show="open" @endif>
              @foreach ($module->lessons as $lesson)
                @php
                  $lessonLock = $curriculum->lock($lesson);
                  $done = $curriculum->isDone($lesson);
                  $isCurrent = $current && $lesson->id === $current->id;
                @endphp
                <li wire:key="cvl-{{ $lesson->id }}">
                  <button type="button"
                          @class(['cv-lesson', 'is-current' => $isCurrent, 'is-done' => $done, 'is-locked' => $lessonLock])
                          wire:click="select({{ $lesson->id }})"
                          x-on:click="menu = false"
                          @disabled($lessonLock)
                          @if ($lessonLock)
                            title="{{ \App\Support\Curriculum::lockHint($lessonLock) }}"
                          @endif>
                    <span class="cv-tick" aria-hidden="true">
                      @if ($lessonLock)
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                      @elseif ($done)
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M20 6 9 17l-5-5"/></svg>
                      @endif
                    </span>
                    <span class="cv-lesson-txt">
                      {{ $lesson->title }}
                      <small>
                        {{ $lesson->type->label() }}@if ($lesson->duration_label) · {{ $lesson->duration_label }}@endif
                        @if ($lessonLock && $lessonLock['reason'] === 'drip') · le {{ $lessonLock['until']->translatedFormat('d M') }}@endif
                      </small>
                    </span>
                  </button>
                </li>
              @endforeach
            </ol>
          </div>
        @endforeach
      </aside>

      {{-- ---------------- Leçon ---------------- --}}
      <main class="cv-main">
        @if (! $current)
          <div class="mkt-card"><div class="empty"><p>Choisissez une leçon dans le programme.</p></div></div>
        @elseif ($lock)
          <div class="mkt-card cv-locked">
            <span class="cv-locked-ic">🔒</span>
            <h3>{{ $current->title }}</h3>
            @if ($lock['reason'] === 'partial')
              <p>Ce module ne fait pas partie de votre accès. Contactez-nous si vous souhaitez l'obtenir.</p>
            @elseif ($lock['reason'] === 'drip')
              <p>Cette leçon s'ouvrira le <b>{{ $lock['until']->translatedFormat('l d F Y') }}</b>.</p>
            @else
              <p>Terminez d'abord la leçon « <b>{{ $lock['after']->title }}</b> » pour continuer.</p>
              <button class="mkt-btn" wire:click="select({{ $lock['after']->id }})">Aller à cette leçon</button>
            @endif
          </div>
        @else
          @php
            $kind = $current->isQuiz() ? 'quiz' : $current->mediaKind();
            $premium = ! $formation->isFree();
            $mark = $u->name.' · '.\Illuminate\Support\Str::mask((string) $u->phone, '•', 2, max(0, strlen((string) $u->phone) - 4));
          @endphp

          @if ($kind === 'embed')
            <div class="cv-media">
              <iframe src="{{ $current->embedUrl() }}" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" title="{{ $current->title }}"></iframe>
            </div>
          @elseif ($kind === 'file')
            <div class="lesson-video-wrap">
              <video src="{{ $current->videoStreamUrl() }}" controls controlsList="nodownload" preload="metadata"
                     oncontextmenu="return false" style="width:100%;height:100%;display:block;background:#000"></video>
              @if ($premium && $u->phone)<span class="video-watermark">{{ $mark }}</span>@endif
            </div>
          @elseif ($kind === 'document')
            <div class="cv-media is-doc">
              <iframe src="{{ $current->primaryDocument()->downloadUrl() }}#toolbar=0" title="{{ $current->title }}"></iframe>
            </div>
          @endif

          <article class="cv-lesson-body">
            <p class="cv-overline">Leçon {{ $curriculum->position($current) }} sur {{ $lessons->count() }}@if ($current->module && $formation->show_module_titles) · {{ $current->module->title }}@endif</p>
            <h3>{{ $current->title }}</h3>

            @if (filled($current->content))
              <div class="cv-prose">{{ \App\Support\RichText::toHtml($current->content) }}</div>
            @elseif ($kind === 'none')
              <p class="muted">Le contenu détaillé de cette leçon sera bientôt disponible.</p>
            @endif

            {{-- Quiz --}}
            @if ($kind === 'quiz')
              @php $questions = $current->quizQuestions(); @endphp
              @if (empty($questions))
                <p class="muted">Ce quiz est en cours de préparation.</p>
              @else
                <form class="cv-quiz" wire:submit="submitQuiz">
                  <p class="cv-quiz-intro">
                    {{ count($questions) }} question(s) · réussite à partir de <b>{{ $current->quiz_pass_percent }} %</b>
                    @if ($lastAttempt && ! $quizResult)
                      · dernier essai : <b>{{ $lastAttempt->score }} %</b> {{ $lastAttempt->passed ? '✓ réussi' : '' }}
                    @endif
                  </p>
                  @foreach ($questions as $qi => $question)
                    @php $answered = $quizResult !== null; $ok = $quizResult['correct'][$qi] ?? null; @endphp
                    <fieldset @class(['cv-q', 'is-ok' => $answered && $ok, 'is-ko' => $answered && ! $ok]) wire:key="q-{{ $current->id }}-{{ $qi }}">
                      <legend><span>{{ $qi + 1 }}.</span> {{ $question['question'] }}</legend>
                      @foreach ($question['options'] as $oi => $option)
                        <label @class(['cv-opt', 'is-right' => $answered && $option['is_correct'], 'is-wrong' => $answered && ! $option['is_correct'] && (string) ($answers[$qi] ?? '') === (string) $oi])>
                          <input type="radio" name="q{{ $qi }}" value="{{ $oi }}" wire:model="answers.{{ $qi }}" @disabled($answered)>
                          <span>{{ $option['text'] }}</span>
                        </label>
                      @endforeach
                      @error("answers.$qi") <span class="inline-err">{{ $message }}</span> @enderror
                      @if ($answered && $question['explanation'])
                        <p class="cv-q-expl">💡 {{ $question['explanation'] }}</p>
                      @endif
                    </fieldset>
                  @endforeach
                  @error('answers') <span class="inline-err">{{ $message }}</span> @enderror

                  @if ($quizResult)
                    <div @class(['cv-banner', 'is-success' => $quizResult['passed'], 'is-warn' => ! $quizResult['passed']])>
                      <div>
                        <b>Score : {{ $quizResult['score'] }} %</b>
                        <span>{{ $quizResult['passed'] ? 'Bravo, quiz réussi — leçon validée !' : 'Pas encore — il faut '.$current->quiz_pass_percent.' % pour valider. Relisez la leçon et réessayez.' }}</span>
                      </div>
                      <button type="button" class="mkt-btn secondary" wire:click="retryQuiz">Recommencer</button>
                    </div>
                  @else
                    <button type="submit" class="mkt-btn" wire:loading.attr="disabled" wire:target="submitQuiz">Valider mes réponses</button>
                  @endif
                </form>
              @endif
            @endif

            {{-- Ressources --}}
            @php $resources = $current->attachments->reject(fn ($a) => $kind === 'document' && $a->is($current->primaryDocument())); @endphp
            @if ($resources->isNotEmpty())
              <div class="lesson-resources">
                <b>Ressources à télécharger</b>
                @foreach ($resources as $a)
                  <a href="{{ $a->downloadUrl() }}" target="_blank" rel="noopener">
                    <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 14h6M9 18h6"/></svg>
                    <span>{{ $a->title }}</span>
                    <span class="muted">{{ $a->humanSize() }}</span>
                  </a>
                @endforeach
              </div>
            @endif

            {{-- Navigation --}}
            @php $doneNow = $curriculum->isDone($current); @endphp
            <div class="lesson-nav cv-nav">
              <button class="mkt-btn secondary" wire:click="go('prev')" @disabled(! $previous)>← Précédente</button>
              @unless ($kind === 'quiz' && ! empty($current->quizQuestions()))
                <button class="mkt-btn {{ $doneNow ? 'secondary' : '' }}" wire:click="toggleComplete">
                  @if ($doneNow)
                    Terminée ✓
                  @else
                    <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 6 9 17l-5-5"/></svg>
                    Marquer comme terminée
                  @endif
                </button>
              @endunless
              <button class="mkt-btn {{ $doneNow && $next ? '' : 'secondary' }}" wire:click="go('next')" @disabled(! $next || $curriculum->lock($next))>Suivante →</button>
            </div>
          </article>

          {{-- Commentaires --}}
          @if ($current->comments_enabled)
            <section class="cv-comments mkt-card">
              <h4>Questions & commentaires <span class="muted">({{ $comments->count() }})</span></h4>
              <form wire:submit="postComment" class="cv-comment-form">
                <textarea wire:model="comment" rows="3" maxlength="{{ \App\Models\LessonComment::MAX_LENGTH }}" placeholder="Une question sur cette leçon ? L'équipe vous répond ici."></textarea>
                @error('comment') <span class="inline-err">{{ $message }}</span> @enderror
                <button type="submit" class="mkt-btn sm" wire:loading.attr="disabled" wire:target="postComment">Publier</button>
              </form>
              @forelse ($comments as $c)
                <div class="cv-comment" wire:key="cmt-{{ $c->id }}">
                  <div class="cv-comment-meta"><b>{{ $c->user?->name ?? 'Membre' }}</b> · {{ $c->created_at->diffForHumans() }}</div>
                  <p>{{ $c->body }}</p>
                  @foreach ($c->replies as $r)
                    <div class="cv-comment is-reply" wire:key="cmt-{{ $r->id }}">
                      <div class="cv-comment-meta"><b>{{ $r->user?->name }}</b> @if ($r->isFromStaff())<span class="cv-staff">Équipe</span>@endif · {{ $r->created_at->diffForHumans() }}</div>
                      <p>{{ $r->body }}</p>
                    </div>
                  @endforeach
                </div>
              @empty
                <p class="muted">Aucun commentaire pour l'instant — soyez le premier à poser une question.</p>
              @endforelse
            </section>
          @endif
        @endif
      </main>
    </div>
  @endif

</div>
