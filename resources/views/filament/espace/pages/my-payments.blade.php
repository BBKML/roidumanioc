<x-filament-panels::page>
    @if ($payments->isEmpty())
        <x-espace::empty icon="heroicon-o-banknotes" heading="Aucun paiement pour l'instant."
            description="Quand vous achetez une formation, votre paiement apparaît ici le temps de sa vérification.">
            <x-filament::button tag="a" :href="\App\Filament\Espace\Pages\Catalog::getUrl(['onglet' => 'explorer'])">Voir les formations</x-filament::button>
        </x-espace::empty>
    @else
        <x-filament::section>
            @include('filament.espace.partials.payments-table', ['payments' => $payments])
        </x-filament::section>
    @endif
</x-filament-panels::page>
