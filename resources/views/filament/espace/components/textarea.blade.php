{{-- Zone de texte reliée à une propriété Livewire, avec son message d'erreur. --}}
@props(['model', 'rows' => 3, 'placeholder' => null, 'label' => null])
<div class="flex flex-col gap-1.5">
    @if ($label)
        <label for="{{ $model }}" class="text-sm font-medium text-gray-950 dark:text-white">{{ $label }}</label>
    @endif
    <x-filament::input.wrapper :valid="! $errors->has($model)">
        <textarea id="{{ $model }}" wire:model="{{ $model }}" rows="{{ $rows }}" placeholder="{{ $placeholder }}"
                  {{ $attributes->class('block w-full resize-y border-none bg-transparent px-3 py-2 text-base text-gray-950 placeholder:text-gray-400 focus:ring-0 sm:text-sm dark:text-white') }}></textarea>
    </x-filament::input.wrapper>
    @error($model)
        <p class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
    @enderror
</div>
