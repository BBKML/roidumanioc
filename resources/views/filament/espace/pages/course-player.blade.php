{{--
  Lecteur de cours (façon systeme.io). Tout contenu saisi par un apprenant ou l'admin passe
  par {{ }} ; le contenu riche d'une leçon passe par RichText::toHtml() (assaini).
--}}
<x-filament-panels::page>
    <div x-data="{ menu: false }" class="grid gap-6">

        {{-- Progression --}}
        <div class="flex flex-wrap items-center gap-4">
            <div class="min-w-64 flex-1" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress['pct'] }}" aria-label="Progression">
                <div class="h-2.5 overflow-hidden rounded-full bg-gray-200 dark:bg-white/10">
                    <div class="h-full rounded-full bg-primary-600 transition-all" style="width: {{ $progress['pct'] }}%"></div>
                </div>
                <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400">
                    <b class="text-gray-950 dark:text-white">{{ $progress['pct'] }} %</b> · {{ $progress['done'] }}/{{ $progress['total'] }} leçons terminées
                </p>
            </div>
            <x-filament::button color="gray" icon="heroicon-m-bars-3-bottom-left" class="lg:hidden" x-on:click="menu = ! menu" x-bind:aria-expanded="menu">
                Programme
            </x-filament::button>
        </div>

        @if ($isPreview)
            <div class="rounded-xl bg-info-50 px-4 py-3 text-sm text-info-800 ring-1 ring-info-600/20 dark:bg-info-500/10 dark:text-info-300">
                <b>Aperçu administrateur</b> — tous les verrous sont levés pour vous. Les apprenants voient les ouvertures programmées et l'accès séquentiel.
            </div>
        @endif

        @if ($isComplete && $progress['total'] > 0)
            <div class="flex flex-wrap items-center gap-4 rounded-xl bg-success-50 px-5 py-4 ring-1 ring-success-600/20 dark:bg-success-500/10">
                <span class="text-3xl" aria-hidden="true">🏆</span>
                <div class="flex-1 text-sm">
                    <p class="font-semibold text-success-800 dark:text-success-300">Félicitations, vous avez terminé cette formation !</p>
                    @if ($certificate)
                        <p class="text-success-700 dark:text-success-400">Votre certificat de réussite est disponible.</p>
                    @endif
                </div>
                @if ($certificate)
                    <x-filament::button tag="a" color="success" icon="heroicon-m-academic-cap" :href="route('certificates.show', $certificate)" target="_blank" rel="noopener">
                        Voir mon certificat
                    </x-filament::button>
                @endif
            </div>
        @endif

        @if ($lessons->isEmpty())
            <x-espace::empty icon="heroicon-o-book-open" heading="Programme en préparation" description="Le programme de cette formation est en cours de préparation. Revenez bientôt !" />
        @else
            <div class="grid items-start gap-6 lg:grid-cols-[20rem_minmax(0,1fr)]">

                {{-- ---------------- Programme ---------------- --}}
                <aside class="hidden lg:sticky lg:top-20 lg:block" x-bind:class="menu ? '!block' : ''">
                    <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                        @foreach ($curriculum->modules() as $mIndex => $module)
                            @continue($module->lessons->isEmpty())
                            @php $moduleDone = $module->lessons->filter(fn ($l) => $curriculum->isDone($l))->count(); @endphp
                            <div class="border-b border-gray-100 last:border-b-0 dark:border-white/5"
                                 x-data="{ open: {{ $module->lessons->contains('id', $current?->id) || $mIndex === 0 ? 'true' : 'false' }} }"
                                 wire:key="cpm-{{ $module->id }}">
                                @if ($formation->show_module_titles)
                                    <button type="button" class="flex w-full items-center gap-3 px-4 py-3 text-start hover:bg-gray-50 dark:hover:bg-white/5" x-on:click="open = ! open" x-bind:aria-expanded="open">
                                        <span class="flex-1">
                                            <span class="block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Module {{ $loop->iteration }}</span>
                                            <span class="block text-sm font-semibold text-gray-950 dark:text-white">{{ $module->title }}</span>
                                        </span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $moduleDone }}/{{ $module->lessons->count() }}</span>
                                        <x-filament::icon icon="heroicon-m-chevron-down" class="size-4 text-gray-400 transition" x-bind:class="open ? 'rotate-180' : ''" />
                                    </button>
                                @endif
                                <ol class="pb-2" @if ($formation->show_module_titles) x-show="open" @endif>
                                    @foreach ($module->lessons as $lesson)
                                        @php
                                            $lessonLock = $curriculum->lock($lesson);
                                            $done = $curriculum->isDone($lesson);
                                            $isCurrent = $current && $lesson->id === $current->id;
                                        @endphp
                                        <li wire:key="cpl-{{ $lesson->id }}">
                                            <button type="button"
                                                    wire:click="select({{ $lesson->id }})"
                                                    x-on:click="menu = false"
                                                    @disabled($lessonLock)
                                                    @if ($lessonLock)
                                                        title="{{ \App\Support\Curriculum::lockHint($lessonLock) }}"
                                                    @endif
                                                    @class([
                                                        'flex w-full items-start gap-3 px-4 py-2 text-start text-sm transition',
                                                        'bg-primary-50 dark:bg-primary-500/10' => $isCurrent,
                                                        'hover:bg-gray-50 dark:hover:bg-white/5' => ! $isCurrent && ! $lessonLock,
                                                        'cursor-not-allowed opacity-60' => $lessonLock,
                                                    ])>
                                                <span @class([
                                                    'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full ring-1',
                                                    'bg-primary-600 text-white ring-primary-600' => $done && ! $lessonLock,
                                                    'bg-gray-100 text-gray-400 ring-gray-200 dark:bg-white/5 dark:ring-white/10' => $lessonLock,
                                                    'ring-gray-300 dark:ring-white/20' => ! $done && ! $lessonLock,
                                                ]) aria-hidden="true">
                                                    @if ($lessonLock)
                                                        <x-filament::icon icon="heroicon-m-lock-closed" class="size-3" />
                                                    @elseif ($done)
                                                        <x-filament::icon icon="heroicon-m-check" class="size-3.5" />
                                                    @endif
                                                </span>
                                                <span class="flex-1">
                                                    <span @class(['block', 'font-semibold text-primary-700 dark:text-primary-400' => $isCurrent, 'text-gray-800 dark:text-gray-200' => ! $isCurrent])>{{ $lesson->title }}</span>
                                                    <span class="block text-xs text-gray-500 dark:text-gray-400">
                                                        {{ $lesson->type->label() }}@if ($lesson->duration_label) · {{ $lesson->duration_label }}@endif
                                                        @if ($lessonLock && $lessonLock['reason'] === 'drip') · le {{ $lessonLock['until']->translatedFormat('d M') }}@endif
                                                    </span>
                                                </span>
                                            </button>
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        @endforeach
                    </div>
                </aside>

                {{-- ---------------- Leçon ---------------- --}}
                <div class="grid min-w-0 gap-6">
                    @if (! $current)
                        <x-espace::empty icon="heroicon-o-cursor-arrow-rays" heading="Choisissez une leçon" description="Sélectionnez une leçon dans le programme pour commencer." />
                    @elseif ($lock)
                        <x-filament::section>
                            <div class="grid justify-items-center gap-3 py-8 text-center">
                                <span class="flex size-14 items-center justify-center rounded-full bg-gray-100 dark:bg-white/5">
                                    <x-filament::icon icon="heroicon-o-lock-closed" class="size-7 text-gray-500" />
                                </span>
                                <h3 class="text-lg font-semibold text-gray-950 dark:text-white">{{ $current->title }}</h3>
                                @if ($lock['reason'] === 'partial')
                                    <p class="max-w-md text-sm text-gray-600 dark:text-gray-400">Ce module ne fait pas partie de votre accès. Contactez-nous si vous souhaitez l'obtenir.</p>
                                @elseif ($lock['reason'] === 'drip')
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Cette leçon s'ouvrira le <b>{{ $lock['until']->translatedFormat('l d F Y') }}</b>.</p>
                                @else
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Terminez d'abord la leçon « <b>{{ $lock['after']->title }}</b> » pour continuer.</p>
                                    <x-filament::button wire:click="select({{ $lock['after']->id }})">Aller à cette leçon</x-filament::button>
                                @endif
                            </div>
                        </x-filament::section>
                    @else
                        @php
                            $kind = $current->isQuiz() ? 'quiz' : $current->mediaKind();
                            $premium = ! $formation->isFree();
                            $mark = $user->name.' · '.\Illuminate\Support\Str::mask((string) $user->phone, '•', 2, max(0, strlen((string) $user->phone) - 4));
                        @endphp

                        @if ($kind === 'embed')
                            <div class="aspect-video overflow-hidden rounded-xl bg-black shadow-sm">
                                <iframe src="{{ $current->embedUrl() }}" class="size-full" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" title="{{ $current->title }}"></iframe>
                            </div>
                        @elseif ($kind === 'file')
                            <div class="relative aspect-video overflow-hidden rounded-xl bg-black shadow-sm">
                                <video src="{{ $current->videoStreamUrl() }}" class="size-full" controls controlsList="nodownload" preload="metadata" oncontextmenu="return false"></video>
                                @if ($premium && $user->phone)
                                    <span class="pointer-events-none absolute end-4 top-4 select-none rounded bg-black/30 px-2 py-1 text-xs text-white/70">{{ $mark }}</span>
                                @endif
                            </div>
                        @elseif ($kind === 'document')
                            <div class="h-[70vh] overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
                                <iframe src="{{ $current->primaryDocument()->downloadUrl() }}#toolbar=0" class="size-full" title="{{ $current->title }}"></iframe>
                            </div>
                        @endif

                        <x-filament::section>
                            <p class="text-xs font-medium uppercase tracking-wide text-primary-600 dark:text-primary-400">
                                Leçon {{ $curriculum->position($current) }} sur {{ $lessons->count() }}@if ($current->module && $formation->show_module_titles) · {{ $current->module->title }}@endif
                            </p>
                            <h2 class="mt-1 text-xl font-bold text-gray-950 dark:text-white">{{ $current->title }}</h2>

                            @if (filled($current->content))
                                <div class="fi-prose mt-4">{{ \App\Support\RichText::toHtml($current->content) }}</div>
                            @elseif ($kind === 'none')
                                <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">Le contenu détaillé de cette leçon sera bientôt disponible.</p>
                            @endif

                            {{-- Quiz --}}
                            @if ($kind === 'quiz')
                                @php $questions = $current->quizQuestions(); @endphp
                                @if (empty($questions))
                                    <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">Ce quiz est en cours de préparation.</p>
                                @else
                                    <form class="mt-6 grid gap-5" wire:submit="submitQuiz">
                                        <p class="text-sm text-gray-600 dark:text-gray-400">
                                            {{ count($questions) }} question(s) · réussite à partir de <b>{{ $current->quiz_pass_percent }} %</b>
                                            @if ($lastAttempt && ! $quizResult)
                                                · dernier essai : <b>{{ $lastAttempt->score }} %</b> {{ $lastAttempt->passed ? '✓ réussi' : '' }}
                                            @endif
                                        </p>
                                        @foreach ($questions as $qi => $question)
                                            @php $answered = $quizResult !== null; $ok = $quizResult['correct'][$qi] ?? null; @endphp
                                            <fieldset wire:key="q-{{ $current->id }}-{{ $qi }}" @class([
                                                'grid gap-2 rounded-xl p-4 ring-1',
                                                'ring-gray-200 dark:ring-white/10' => ! $answered,
                                                'bg-success-50/60 ring-success-600/30 dark:bg-success-500/5' => $answered && $ok,
                                                'bg-danger-50/60 ring-danger-600/30 dark:bg-danger-500/5' => $answered && ! $ok,
                                            ])>
                                                <legend class="px-1 text-sm font-semibold text-gray-950 dark:text-white">{{ $qi + 1 }}. {{ $question['question'] }}</legend>
                                                @foreach ($question['options'] as $oi => $option)
                                                    @php $picked = (string) ($answers[$qi] ?? '') === (string) $oi; @endphp
                                                    <label @class([
                                                        'flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2 text-sm ring-1 transition',
                                                        'ring-gray-200 hover:bg-gray-50 dark:ring-white/10 dark:hover:bg-white/5' => ! $answered,
                                                        'bg-success-100 font-medium text-success-800 ring-success-600/40 dark:bg-success-500/10 dark:text-success-300' => $answered && $option['is_correct'],
                                                        'bg-danger-100 text-danger-800 ring-danger-600/40 dark:bg-danger-500/10 dark:text-danger-300' => $answered && ! $option['is_correct'] && $picked,
                                                        'ring-gray-200 opacity-70 dark:ring-white/10' => $answered && ! $option['is_correct'] && ! $picked,
                                                    ])>
                                                        <input type="radio" class="fi-radio-input" name="q{{ $qi }}" value="{{ $oi }}" wire:model="answers.{{ $qi }}" @disabled($answered)>
                                                        <span>{{ $option['text'] }}</span>
                                                    </label>
                                                @endforeach
                                                @error("answers.$qi") <p class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p> @enderror
                                                @if ($answered && $question['explanation'])
                                                    <p class="text-sm text-gray-600 dark:text-gray-400">💡 {{ $question['explanation'] }}</p>
                                                @endif
                                            </fieldset>
                                        @endforeach
                                        @error('answers') <p class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p> @enderror

                                        @if ($quizResult)
                                            <div @class([
                                                'flex flex-wrap items-center gap-4 rounded-xl px-4 py-3 ring-1',
                                                'bg-success-50 ring-success-600/20 dark:bg-success-500/10' => $quizResult['passed'],
                                                'bg-warning-50 ring-warning-600/20 dark:bg-warning-500/10' => ! $quizResult['passed'],
                                            ])>
                                                <div class="flex-1 text-sm">
                                                    <p class="font-semibold text-gray-950 dark:text-white">Score : {{ $quizResult['score'] }} %</p>
                                                    <p class="text-gray-700 dark:text-gray-300">{{ $quizResult['passed'] ? 'Bravo, quiz réussi — leçon validée !' : 'Pas encore — il faut '.$current->quiz_pass_percent.' % pour valider. Relisez la leçon et réessayez.' }}</p>
                                                </div>
                                                <x-filament::button color="gray" wire:click="retryQuiz">Recommencer</x-filament::button>
                                            </div>
                                        @else
                                            <div>
                                                <x-filament::button type="submit" icon="heroicon-m-check-badge" wire:target="submitQuiz">Valider mes réponses</x-filament::button>
                                            </div>
                                        @endif
                                    </form>
                                @endif
                            @endif

                            {{-- Ressources --}}
                            @php $resources = $current->attachments->reject(fn ($a) => $kind === 'document' && $a->is($current->primaryDocument())); @endphp
                            @if ($resources->isNotEmpty())
                                <div class="mt-6 grid gap-2">
                                    <p class="text-sm font-semibold text-gray-950 dark:text-white">Ressources à télécharger</p>
                                    @foreach ($resources as $a)
                                        <a href="{{ $a->downloadUrl() }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm ring-1 ring-gray-200 hover:bg-gray-50 dark:ring-white/10 dark:hover:bg-white/5">
                                            <x-filament::icon icon="heroicon-o-document-arrow-down" class="size-5 text-primary-600" />
                                            <span class="flex-1 font-medium text-gray-800 dark:text-gray-200">{{ $a->title }}</span>
                                            <span class="text-xs text-gray-500">{{ $a->humanSize() }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Navigation --}}
                            @php $doneNow = $curriculum->isDone($current); @endphp
                            <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-5 dark:border-white/5">
                                <x-filament::button color="gray" icon="heroicon-m-arrow-left" wire:click="go('prev')" :disabled="! $previous">Précédente</x-filament::button>
                                @unless ($kind === 'quiz' && ! empty($current->quizQuestions()))
                                    <x-filament::button :color="$doneNow ? 'success' : 'primary'" :outlined="$doneNow" icon="heroicon-m-check" wire:click="toggleComplete">
                                        {{ $doneNow ? 'Terminée' : 'Marquer comme terminée' }}
                                    </x-filament::button>
                                @endunless
                                <x-filament::button :color="$doneNow && $next ? 'primary' : 'gray'" icon="heroicon-m-arrow-right" icon-position="after" wire:click="go('next')" :disabled="! $next || $curriculum->lock($next)">Suivante</x-filament::button>
                            </div>
                        </x-filament::section>

                        {{-- Commentaires --}}
                        @if ($current->comments_enabled)
                            <x-filament::section icon="heroicon-o-chat-bubble-left-right">
                                <x-slot name="heading">Questions & commentaires <span class="text-gray-400">({{ $comments->count() }})</span></x-slot>

                                <form wire:submit="postComment" class="grid gap-3">
                                    <x-espace::textarea model="comment" rows="3" placeholder="Une question sur cette leçon ? L'équipe vous répond ici." :maxlength="\App\Models\LessonComment::MAX_LENGTH" />
                                    <div>
                                        <x-filament::button type="submit" size="sm" wire:target="postComment">Publier</x-filament::button>
                                    </div>
                                </form>

                                <div class="mt-6 grid gap-4">
                                    @forelse ($comments as $c)
                                        <div wire:key="cmt-{{ $c->id }}" class="grid gap-3">
                                            <div>
                                                <p class="text-xs text-gray-500"><b class="text-gray-800 dark:text-gray-200">{{ $c->user?->name ?? 'Membre' }}</b> · {{ $c->created_at->diffForHumans() }}</p>
                                                <p class="mt-1 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $c->body }}</p>
                                            </div>
                                            @foreach ($c->replies as $r)
                                                <div wire:key="cmt-{{ $r->id }}" class="ms-6 border-s-2 border-primary-200 ps-4 dark:border-primary-500/30">
                                                    <p class="flex items-center gap-2 text-xs text-gray-500">
                                                        <b class="text-gray-800 dark:text-gray-200">{{ $r->user?->name }}</b>
                                                        @if ($r->isFromStaff())<x-filament::badge size="sm">Équipe</x-filament::badge>@endif
                                                        · {{ $r->created_at->diffForHumans() }}
                                                    </p>
                                                    <p class="mt-1 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $r->body }}</p>
                                                </div>
                                            @endforeach
                                        </div>
                                    @empty
                                        <p class="text-sm text-gray-500 dark:text-gray-400">Aucun commentaire pour l'instant — soyez le premier à poser une question.</p>
                                    @endforelse
                                </div>
                            </x-filament::section>
                        @endif
                    @endif
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
