{{--
  Étapes d'un parcours (demande, collaboration, commande, livraison).
  `furthest` = index de l'étape la plus avancée atteinte, `current` = index de l'étape
  courante (null si le parcours est sorti du chemin nominal). La DERNIÈRE étape, une fois
  atteinte, est toujours « faite », jamais « en cours » (bug corrigé dans l'ancien espace).
  `terminal` = ['label' => …, 'date' => …] pour une issue négative (refusée, annulée).
--}}
@props(['steps', 'furthest' => null, 'current' => null, 'terminal' => null])

<ol class="grid gap-0">
    @foreach ($steps as $i => $step)
        @php
            $isLast = $i === count($steps) - 1 && ! $terminal;
            $state = $furthest !== null && $i <= $furthest
                ? (($i === $current && $i !== count($steps) - 1) ? 'current' : 'done')
                : 'upcoming';
        @endphp
        <li class="relative flex gap-3 pb-5 last:pb-0">
            @unless ($isLast)
                <span @class([
                    'absolute start-[0.9375rem] top-8 -bottom-0 w-0.5',
                    'bg-primary-600' => $state === 'done',
                    'bg-gray-200 dark:bg-white/10' => $state !== 'done',
                ]) aria-hidden="true"></span>
            @endunless
            <span @class([
                'relative z-10 flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                'bg-primary-600 text-white' => $state === 'done',
                'bg-white text-primary-700 ring-2 ring-primary-600 dark:bg-gray-900 dark:text-primary-400' => $state === 'current',
                'bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400' => $state === 'upcoming',
            ])>
                @if ($state === 'done')
                    <x-filament::icon icon="heroicon-m-check" class="size-4" />
                @else
                    {{ $i + 1 }}
                @endif
            </span>
            <span class="pt-1">
                <span @class([
                    'block text-sm font-semibold',
                    'text-gray-950 dark:text-white' => $state !== 'upcoming',
                    'text-gray-500 dark:text-gray-400' => $state === 'upcoming',
                ])>{{ is_string($step) ? $step : $step->label() }}</span>
                @if ($state === 'current')
                    <span class="block text-xs font-medium text-primary-600 dark:text-primary-400">Étape actuelle</span>
                @endif
            </span>
        </li>
    @endforeach

    @if ($terminal)
        <li class="relative flex gap-3">
            <span class="relative z-10 flex size-8 shrink-0 items-center justify-center rounded-full bg-danger-600 text-white">
                <x-filament::icon icon="heroicon-m-x-mark" class="size-4" />
            </span>
            <span class="pt-1">
                <span class="block text-sm font-semibold text-danger-700 dark:text-danger-400">{{ $terminal['label'] }}</span>
                @if ($terminal['date'] ?? null)
                    <span class="block text-xs text-gray-500">{{ $terminal['date'] }}</span>
                @endif
            </span>
        </li>
    @endif
</ol>
