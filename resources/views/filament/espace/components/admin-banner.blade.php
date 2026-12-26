{{-- Bandeau « Vue administrateur — lecture seule » des écrans partagés (demande, collaboration, commande). --}}
@props(['backUrl', 'backLabel'])

<div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-dashed border-warning-400 bg-warning-50 px-5 py-4 dark:border-warning-500/40 dark:bg-warning-500/10">
    <p class="text-sm text-warning-900 dark:text-warning-200">
        <b>Vue administrateur — lecture seule.</b> {{ $slot }}
    </p>
    <x-filament::button tag="a" color="gray" size="sm" icon="heroicon-m-arrow-left" :href="$backUrl">{{ $backLabel }}</x-filament::button>
</div>
