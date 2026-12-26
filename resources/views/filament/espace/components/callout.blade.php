{{-- Encart d'état (issue négative, litige, succès) en tête d'un écran de suivi. --}}
@props(['color' => 'danger', 'icon' => 'heroicon-o-exclamation-triangle'])

<div @class([
    'flex items-start gap-3 rounded-xl px-5 py-4 text-sm ring-1',
    'bg-danger-50 text-danger-800 ring-danger-600/20 dark:bg-danger-500/10 dark:text-danger-300' => $color === 'danger',
    'bg-success-50 text-success-800 ring-success-600/20 dark:bg-success-500/10 dark:text-success-300' => $color === 'success',
    'bg-info-50 text-info-800 ring-info-600/20 dark:bg-info-500/10 dark:text-info-300' => $color === 'info',
])>
    <x-filament::icon :icon="$icon" class="mt-0.5 size-5 shrink-0" />
    <div class="flex flex-1 flex-wrap items-center justify-between gap-3">{{ $slot }}</div>
</div>
