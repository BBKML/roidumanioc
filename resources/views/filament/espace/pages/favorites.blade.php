@php use App\Filament\Espace\Pages\ContactOffer; @endphp
<x-filament-panels::page>
    @if ($favorites->isEmpty())
        <x-espace::empty icon="heroicon-o-heart" heading="Vous n'avez encore ajouté aucun producteur à vos favoris."
            description="Cliquez sur le cœur d'une fiche producteur du catalogue pour la retrouver ici.">
            <x-filament::button tag="a" :href="route('producers.index')">Parcourir les producteurs</x-filament::button>
        </x-espace::empty>
    @else
        <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($favorites as $producer)
                <article class="flex flex-col gap-3 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" wire:key="fav-{{ $producer->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <a href="{{ route('producers.show', $producer) }}" class="font-semibold text-gray-950 hover:text-primary-600 dark:text-white">{{ $producer->business_name }}</a>
                        @if ($producer->isVerified())
                            <x-filament::badge color="success" icon="heroicon-m-check-badge">Vérifié</x-filament::badge>
                        @endif
                    </div>
                    <p class="text-sm text-gray-500">{{ $producer->activity_type->label() }} · {{ $producer->zone }}</p>
                    <p class="flex items-center gap-1 text-sm text-gray-700 dark:text-gray-200">
                        <x-filament::icon icon="heroicon-m-star" class="size-4 text-amber-500" />
                        @if ($producer->reviews_count > 0)
                            {{ number_format((float) $producer->avg_rating, 1, ',', ' ') }}/5 sur {{ $producer->reviews_count }} avis
                        @else
                            Pas encore d'évaluation
                        @endif
                    </p>
                    @if ($producer->cropOffers->isNotEmpty())
                        <ul class="flex flex-col gap-1 text-sm">
                            @foreach ($producer->cropOffers as $offer)
                                <li><x-filament::link :href="ContactOffer::getUrl(['offer' => $offer])" size="sm">{{ $offer->product_name }}</x-filament::link></li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="mt-auto flex justify-end border-t border-gray-100 pt-3 dark:border-white/5">
                        {{ ($this->unfavoriteAction)(['producer' => $producer->id]) }}
                    </div>
                </article>
            @endforeach
        </div>
    @endif

</x-filament-panels::page>
