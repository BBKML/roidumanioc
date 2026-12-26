{{-- État vide (liste sans élément). --}}
@props(['icon' => 'heroicon-o-inbox', 'heading', 'description' => null])
<div {{ $attributes->class('flex flex-col items-center justify-center gap-3 rounded-xl bg-white px-6 py-12 text-center shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10') }}>
    <span class="flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400">
        <x-filament::icon :icon="$icon" class="size-6" />
    </span>
    <p class="text-base font-semibold text-gray-950 dark:text-white">{{ $heading }}</p>
    @if ($description)
        <p class="max-w-md text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-2 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
