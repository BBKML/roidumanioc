{{-- Tuile de chiffre clé (tableau de bord). --}}
@props(['label', 'value', 'hint' => null, 'icon' => 'heroicon-o-chart-bar', 'color' => 'primary', 'href' => null])
@php
    $tones = [
        'primary' => 'bg-primary-50 text-primary-600 dark:bg-primary-400/10 dark:text-primary-400',
        'info' => 'bg-sky-50 text-sky-600 dark:bg-sky-400/10 dark:text-sky-400',
        'purple' => 'bg-violet-50 text-violet-600 dark:bg-violet-400/10 dark:text-violet-400',
        'warning' => 'bg-amber-50 text-amber-600 dark:bg-amber-400/10 dark:text-amber-400',
        'danger' => 'bg-rose-50 text-rose-600 dark:bg-rose-400/10 dark:text-rose-400',
    ];
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" wire:navigate @endif
    {{ $attributes->class(['flex flex-col gap-3 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10', 'transition hover:ring-primary-500/40' => $href]) }}>
    <div class="flex items-start justify-between gap-3">
        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $label }}</span>
        <span class="{{ $tones[$color] ?? $tones['primary'] }} flex size-9 items-center justify-center rounded-lg">
            <x-filament::icon :icon="$icon" class="size-5" />
        </span>
    </div>
    <span class="text-3xl font-bold tracking-tight text-gray-950 dark:text-white">{{ $value }}</span>
    @if ($hint)
        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</span>
    @endif
</{{ $tag }}>
