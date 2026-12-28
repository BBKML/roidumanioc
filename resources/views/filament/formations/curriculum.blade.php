{{--
    Constructeur de programme (façon systeme.io). Glisser-déposer via la directive `x-sortable`
    de Filament (SortableJS) : modules entre eux, leçons dans un module ou vers un autre module
    (même groupe « lessons »). Chaque dépôt renvoie le NOUVEL ordre complet au serveur, qui
    vérifie que chaque identifiant appartient bien à cette formation.
--}}
<x-filament-panels::page>
    <div class="rdm-curr">

        <div class="rdm-curr-stats">
            <div class="rdm-curr-stat"><span>{{ $stats['modules'] }}</span>module(s)</div>
            <div class="rdm-curr-stat"><span>{{ $stats['lessons'] }}</span>leçon(s)</div>
            <div class="rdm-curr-stat"><span>{{ $stats['active'] }}</span>visible(s) des apprenants</div>
            <div class="rdm-curr-stat"><span>{{ $stats['drip'] }}</span>à ouverture programmée</div>
            <div class="rdm-curr-flags">
                @if ($formation->sequential_access)
                    <x-filament::badge color="info" icon="heroicon-m-lock-closed">Accès séquentiel</x-filament::badge>
                @endif
                @if ($formation->certificate_enabled)
                    <x-filament::badge color="success" icon="heroicon-m-trophy">Certificat activé</x-filament::badge>
                @endif
                @unless ($formation->isPublished())
                    <x-filament::badge color="gray" icon="heroicon-m-pencil">Brouillon</x-filament::badge>
                @endunless
            </div>
        </div>

        @if ($modules->isEmpty())
            <x-filament::empty-state icon="heroicon-o-queue-list" heading="Aucun module pour l'instant"
                description="Un programme se construit en modules (chapitres), chacun contenant ses leçons.">
                <x-slot name="footer">
                    {{ $this->addModuleAction }}
                </x-slot>
            </x-filament::empty-state>
        @else
            <p class="rdm-curr-hint">
                <x-filament::icon icon="heroicon-m-arrows-up-down" class="rdm-ic" />
                Glissez les poignées pour réordonner les modules ou déplacer une leçon d'un module à l'autre.
            </p>

            <div class="rdm-modules"
                 x-data
                 x-sortable
                 data-sortable-animation-duration="180"
                 x-on:end.stop="$wire.reorderModules($el.sortable.toArray())">
                @foreach ($modules as $index => $module)
                    <section class="rdm-module @unless ($module->is_active) is-inactive @endunless"
                             x-sortable-item="{{ $module->id }}"
                             wire:key="module-{{ $module->id }}"
                             x-data="{ open: true }">
                        <header class="rdm-module-head">
                            <button type="button" class="rdm-handle" x-sortable-handle title="Glisser pour réordonner le module" aria-label="Déplacer le module">
                                <x-filament::icon icon="heroicon-m-bars-3" class="rdm-ic" />
                            </button>
                            <button type="button" class="rdm-chevron" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-label="Replier / déplier">
                                <x-filament::icon icon="heroicon-m-chevron-down" class="rdm-ic" x-bind:class="open ? '' : 'is-collapsed'" />
                            </button>
                            <div class="rdm-module-title">
                                <span class="rdm-overline">Module {{ $index + 1 }}</span>
                                <strong>{{ $module->title }}</strong>
                                @if ($module->description)
                                    <span class="rdm-muted">{{ \Illuminate\Support\Str::limit($module->description, 120) }}</span>
                                @endif
                            </div>
                            <div class="rdm-module-meta">
                                <x-filament::badge color="gray">{{ $module->lessons->count() }} leçon(s)</x-filament::badge>
                                @unless ($module->is_active)
                                    <x-filament::badge color="warning" icon="heroicon-m-eye-slash">Masqué</x-filament::badge>
                                @endunless
                            </div>
                            <div class="rdm-module-actions">
                                <x-filament::button size="sm" icon="heroicon-m-plus" outlined
                                    wire:click="mountAction('createLesson', {{ Js::from(['module' => $module->id]) }})">
                                    Leçon
                                </x-filament::button>
                                <x-filament::dropdown placement="bottom-end">
                                    <x-slot name="trigger">
                                        <x-filament::icon-button icon="heroicon-m-ellipsis-vertical" color="gray" label="Actions du module" />
                                    </x-slot>
                                    <x-filament::dropdown.list>
                                        <x-filament::dropdown.list.item icon="heroicon-m-pencil-square" wire:click="mountAction('editModule', {{ Js::from(['module' => $module->id]) }})">
                                            Modifier
                                        </x-filament::dropdown.list.item>
                                        <x-filament::dropdown.list.item :icon="$module->is_active ? 'heroicon-m-eye-slash' : 'heroicon-m-eye'" wire:click="mountAction('toggleModule', {{ Js::from(['module' => $module->id]) }})">
                                            {{ $module->is_active ? 'Désactiver (masquer)' : 'Activer' }}
                                        </x-filament::dropdown.list.item>
                                        @unless ($loop->first)
                                            <x-filament::dropdown.list.item icon="heroicon-m-arrow-up" wire:click="mountAction('moveModule', {{ Js::from(['module' => $module->id, 'direction' => 'up']) }})">
                                                Monter
                                            </x-filament::dropdown.list.item>
                                        @endunless
                                        @unless ($loop->last)
                                            <x-filament::dropdown.list.item icon="heroicon-m-arrow-down" wire:click="mountAction('moveModule', {{ Js::from(['module' => $module->id, 'direction' => 'down']) }})">
                                                Descendre
                                            </x-filament::dropdown.list.item>
                                        @endunless
                                    </x-filament::dropdown.list>
                                    <x-filament::dropdown.list>
                                        <x-filament::dropdown.list.item icon="heroicon-m-trash" color="danger" wire:click="mountAction('deleteModule', {{ Js::from(['module' => $module->id]) }})">
                                            Supprimer le module
                                        </x-filament::dropdown.list.item>
                                    </x-filament::dropdown.list>
                                </x-filament::dropdown>
                            </div>
                        </header>

                        <ol class="rdm-lessons"
                            x-show="open"
                            x-sortable
                            x-sortable-group="lessons"
                            data-module="{{ $module->id }}"
                            data-sortable-animation-duration="180"
                            x-on:end.stop="
                                $wire.reorderLessons($event.to.dataset.module, $event.to.sortable.toArray());
                                if ($event.from !== $event.to) { $wire.reorderLessons($event.from.dataset.module, $event.from.sortable.toArray()); }
                            ">
                            @forelse ($module->lessons as $lesson)
                                <li class="rdm-lesson @unless ($lesson->is_active) is-inactive @endunless"
                                    x-sortable-item="{{ $lesson->id }}"
                                    wire:key="lesson-{{ $lesson->id }}">
                                    <button type="button" class="rdm-handle" x-sortable-handle title="Glisser pour déplacer la leçon" aria-label="Déplacer la leçon">
                                        <x-filament::icon icon="heroicon-m-bars-2" class="rdm-ic" />
                                    </button>
                                    <span class="rdm-lesson-type is-{{ $lesson->type->value }}">
                                        <x-filament::icon :icon="\App\Filament\Resources\Formations\Pages\ManageCurriculum::typeIcon($lesson)" class="rdm-ic" />
                                    </span>
                                    <button type="button" class="rdm-lesson-title" wire:click="mountAction('editLesson', {{ Js::from(['lesson' => $lesson->id]) }})">
                                        <strong>{{ $lesson->title }}</strong>
                                        <span class="rdm-muted">
                                            {{ $lesson->type->label() }}@if ($lesson->duration_label) · {{ $lesson->duration_label }}@endif
                                            @if ($lesson->isQuiz()) · {{ count($lesson->quizQuestions()) }} question(s) @endif
                                        </span>
                                    </button>
                                    <span class="rdm-lesson-badges">
                                        @if ($lesson->drip_days)
                                            <x-filament::badge color="info" icon="heroicon-m-clock" :tooltip="'S\'ouvre '.$lesson->drip_days.' jour(s) après l\'inscription'">J+{{ $lesson->drip_days }}</x-filament::badge>
                                        @endif
                                        @if ($lesson->attachments_count)
                                            <x-filament::badge color="gray" icon="heroicon-m-paper-clip">{{ $lesson->attachments_count }}</x-filament::badge>
                                        @endif
                                        @if ($lesson->comments_enabled)
                                            <x-filament::badge color="gray" icon="heroicon-m-chat-bubble-left-right">{{ $lesson->comments_count }}</x-filament::badge>
                                        @endif
                                        @unless ($lesson->is_active)
                                            <x-filament::badge color="warning" icon="heroicon-m-eye-slash">Masquée</x-filament::badge>
                                        @endunless
                                    </span>
                                    <x-filament::icon-button icon="heroicon-m-pencil-square" color="gray" label="Modifier la leçon"
                                        wire:click="mountAction('editLesson', {{ Js::from(['lesson' => $lesson->id]) }})" />
                                    <x-filament::dropdown placement="bottom-end">
                                        <x-slot name="trigger">
                                            <x-filament::icon-button icon="heroicon-m-ellipsis-vertical" color="gray" label="Actions de la leçon" />
                                        </x-slot>
                                        <x-filament::dropdown.list>
                                            <x-filament::dropdown.list.item :icon="$lesson->is_active ? 'heroicon-m-eye-slash' : 'heroicon-m-eye'" wire:click="mountAction('toggleLesson', {{ Js::from(['lesson' => $lesson->id]) }})">
                                                {{ $lesson->is_active ? 'Désactiver (masquer)' : 'Activer' }}
                                            </x-filament::dropdown.list.item>
                                            <x-filament::dropdown.list.item icon="heroicon-m-document-duplicate" wire:click="mountAction('duplicateLesson', {{ Js::from(['lesson' => $lesson->id]) }})">
                                                Dupliquer
                                            </x-filament::dropdown.list.item>
                                            @if ($modules->count() > 1)
                                                <x-filament::dropdown.list.item icon="heroicon-m-arrow-right-circle" wire:click="mountAction('moveLesson', {{ Js::from(['lesson' => $lesson->id]) }})">
                                                    Déplacer vers un module…
                                                </x-filament::dropdown.list.item>
                                            @endif
                                            <x-filament::dropdown.list.item icon="heroicon-m-play-circle" :href="\App\Filament\Espace\Pages\CoursePlayer::getUrl(['formation' => $formation, 'lecon' => $lesson->id])" tag="a" target="_blank">
                                                Aperçu
                                            </x-filament::dropdown.list.item>
                                        </x-filament::dropdown.list>
                                        <x-filament::dropdown.list>
                                            <x-filament::dropdown.list.item icon="heroicon-m-trash" color="danger" wire:click="mountAction('deleteLesson', {{ Js::from(['lesson' => $lesson->id]) }})">
                                                Supprimer
                                            </x-filament::dropdown.list.item>
                                        </x-filament::dropdown.list>
                                    </x-filament::dropdown>
                                </li>
                            @empty
                                <li class="rdm-lesson-empty">Module vide — ajoutez une leçon ou glissez-en une ici.</li>
                            @endforelse
                        </ol>
                    </section>
                @endforeach
            </div>

            <div class="rdm-curr-foot">
                {{ $this->addModuleAction }}
            </div>
        @endif
    </div>
</x-filament-panels::page>
