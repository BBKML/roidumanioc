@php use App\Filament\Espace\Pages\CoursePlayer; @endphp
<x-filament-panels::page>
    <x-filament::tabs label="Formations">
        <x-filament::tabs.item :active="$activeTab === 'mes-formations'" wire:click="$set('tab', 'mes-formations')" icon="heroicon-m-play-circle" :badge="$mine->count()">
            Mes formations
        </x-filament::tabs.item>
        <x-filament::tabs.item :active="$activeTab === 'explorer'" wire:click="$set('tab', 'explorer')" icon="heroicon-m-magnifying-glass" :badge="$explore->count()">
            Explorer
        </x-filament::tabs.item>
    </x-filament::tabs>

    @if ($activeTab === 'mes-formations')
        @if ($mine->isEmpty())
            <x-espace::empty icon="heroicon-o-academic-cap" heading="Vous ne suivez encore aucune formation."
                description="Parcourez le catalogue pour commencer — certaines formations sont gratuites.">
                <x-filament::button wire:click="$set('tab', 'explorer')">Explorer les formations</x-filament::button>
            </x-espace::empty>
        @else
            <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($mine as $formation)
                    @php $pct = $formation->progress['pct']; @endphp
                    <article class="flex flex-col overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" wire:key="mine-{{ $formation->id }}">
                        <div class="relative block aspect-video bg-gray-100 dark:bg-white/5">
                            @if ($formation->imageUrl())<img src="{{ $formation->imageUrl() }}" alt="" loading="lazy" class="size-full object-cover">@endif
                            <span class="absolute start-3 top-3">
                                @if ($formation->is_pending)
                                    <x-filament::badge color="warning" icon="heroicon-m-clock">Paiement en vérification</x-filament::badge>
                                @elseif ($formation->is_expired)
                                    <x-filament::badge color="danger" icon="heroicon-m-lock-closed">Accès expiré</x-filament::badge>
                                @elseif ($pct >= 100)
                                    <x-filament::badge color="success" icon="heroicon-m-check">Terminée</x-filament::badge>
                                @endif
                            </span>
                        </div>
                        <div class="flex flex-1 flex-col gap-3 p-5">
                            <span class="text-xs font-semibold uppercase tracking-wide text-primary-600">{{ $formation->category }}</span>
                            <h3 class="text-base font-semibold text-gray-950 dark:text-white">{{ $formation->title }}</h3>
                            <div class="flex items-center gap-3">
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                    <div class="h-full rounded-full bg-primary-600" style="width: {{ $pct }}%"></div>
                                </div>
                                <span class="text-xs font-medium text-gray-600 dark:text-gray-300">{{ $pct }} % · {{ $formation->progress['done'] }}/{{ $formation->progress['total'] }}</span>
                            </div>
                            @if ($formation->is_pending)
                                <p class="text-sm text-gray-500">Votre paiement a bien été reçu. L'équipe le vérifie : votre accès s'ouvrira dès qu'il sera confirmé, vous serez prévenu.</p>
                            @elseif ($formation->is_expired)
                                <p class="text-sm text-gray-500">Votre accès a pris fin le {{ $formation->enrollment->expires_at->translatedFormat('d F Y') }}. Votre progression est conservée.</p>
                            @elseif ($formation->resume && $pct < 100)
                                <p class="text-sm text-gray-500">À suivre : <span class="font-medium text-gray-700 dark:text-gray-200">{{ $formation->resume->title }}</span></p>
                            @endif
                            @if ($formation->is_enrolled && $formation->enrollment?->expires_at)
                                <p class="text-xs text-gray-500">Accès jusqu'au {{ $formation->enrollment->expires_at->translatedFormat('d F Y') }}</p>
                            @endif
                            <div class="mt-auto flex flex-col gap-2 pt-2">
                                @if ($formation->is_pending)
                                    <x-filament::button color="gray" disabled icon="heroicon-m-clock">En attente de vérification</x-filament::button>
                                @elseif ($formation->is_expired && $formation->isFree())
                                    <x-filament::button wire:click="enrollFree({{ $formation->id }})" icon="heroicon-m-arrow-path">Reprendre gratuitement</x-filament::button>
                                @elseif ($formation->is_expired)
                                    <x-filament::button wire:click="buy({{ $formation->id }})" icon="heroicon-m-arrow-path">Renouveler mon accès · {{ number_format($formation->price, 0, ',', ' ') }} FCFA</x-filament::button>
                                @else
                                    <x-filament::button tag="a" :href="CoursePlayer::getUrl(['formation' => $formation]).($formation->resume ? '?lecon='.$formation->resume->id : '')">
                                        {{ $formation->progress['done'] === 0 ? 'Commencer' : ($pct >= 100 ? 'Revoir' : 'Continuer') }}
                                    </x-filament::button>
                                @endif
                                @if (isset($certificates[$formation->id]))
                                    <x-filament::button color="gray" tag="a" :href="route('certificates.show', $certificates[$formation->id])" target="_blank" icon="heroicon-m-trophy">Mon certificat</x-filament::button>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    @else
        @if ($explore->isEmpty())
            <x-espace::empty icon="heroicon-o-check-badge" heading="Vous suivez déjà toutes nos formations publiées."
                description="De nouvelles formations arrivent régulièrement." />
        @else
            <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($explore as $formation)
                    <article class="flex flex-col overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" wire:key="exp-{{ $formation->id }}">
                        <a href="{{ route('formations.show', $formation) }}" target="_blank" rel="noopener" class="relative block aspect-video bg-gray-100 dark:bg-white/5" title="Voir la présentation complète">
                            @if ($formation->imageUrl())<img src="{{ $formation->imageUrl() }}" alt="" loading="lazy" class="size-full object-cover">@endif
                            <span class="absolute start-3 top-3">
                                <x-filament::badge :color="$formation->isFree() ? 'success' : 'warning'">{{ $formation->isFree() ? 'Gratuit' : number_format($formation->price, 0, ',', ' ').' FCFA' }}</x-filament::badge>
                            </span>
                        </a>
                        <div class="flex flex-1 flex-col gap-2 p-5">
                            <span class="text-xs font-semibold uppercase tracking-wide text-primary-600">{{ $formation->category }}</span>
                            <h3 class="text-base font-semibold text-gray-950 dark:text-white">{{ $formation->title }}</h3>
                            <p class="text-sm text-gray-500">{{ $formation->subtitle ?: \Illuminate\Support\Str::limit($formation->description, 120) }}</p>
                            <p class="text-xs text-gray-500">
                                {{ $formation->lessons_count }} leçon{{ $formation->lessons_count > 1 ? 's' : '' }}@if ($formation->duration_label) · {{ $formation->duration_label }}@endif @if ($formation->certificate_enabled) · certificat à la clé @endif
                            </p>
                            <div class="mt-auto flex flex-col gap-2 pt-3">
                                @if ($formation->isFree())
                                    <x-filament::button wire:click="enrollFree({{ $formation->id }})">Commencer gratuitement</x-filament::button>
                                @else
                                    <x-filament::button wire:click="buy({{ $formation->id }})">Obtenir l'accès · {{ number_format($formation->price, 0, ',', ' ') }} FCFA</x-filament::button>
                                @endif
                                <x-filament::link :href="route('formations.show', $formation)" target="_blank" size="sm" class="self-center">Voir le programme</x-filament::link>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    @endif
</x-filament-panels::page>
