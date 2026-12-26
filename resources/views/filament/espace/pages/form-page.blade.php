{{-- Page « formulaire » générique de Mon espace (profil producteur/acheteur, compte…). --}}
<x-filament-panels::page>
    <form wire:submit="save" class="grid gap-6">
        {{ $this->form }}

        <div class="flex flex-wrap items-center gap-3">
            <x-filament::button type="submit" icon="heroicon-m-check">
                {{ $this->getSubmitLabel() }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
