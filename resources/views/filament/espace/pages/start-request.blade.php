{{-- Contacter une offre / répondre à un besoin : rappel de l'objet + formulaire. --}}
<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-3">
        <x-filament::section :heading="$summary['title']" :description="$summary['subtitle']" icon="heroicon-o-cube" class="lg:order-2">
            <dl class="grid gap-3 text-sm">
                @foreach ($summary['facts'] as $label => $value)
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">{{ $label }}</dt>
                        <dd class="text-end font-medium text-gray-950 dark:text-white">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-filament::section>

        <div class="lg:col-span-2 lg:order-1">
            <x-filament::section>
                <form wire:submit="save" class="grid gap-6">
                    {{ $this->form }}
                    <div>
                        <x-filament::button type="submit" icon="heroicon-m-paper-airplane">{{ $submitLabel }}</x-filament::button>
                    </div>
                </form>
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
