{{-- Carte d'une offre producteur (mêmes informations que le catalogue public /produits). --}}
@props(['offer', 'actions' => true])
@php
    $tier1 = $offer->priceTiers->first();
    $displayPrice = $tier1?->price ?? $offer->price_indicative;
    $photo = $offer->photos->first();
    $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ',');
@endphp
<article {{ $attributes->class('flex flex-col overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10') }}>
    <a href="{{ route('products.show', $offer) }}" class="relative block aspect-[4/3] bg-gray-100 dark:bg-white/5">
        <img loading="lazy" src="{{ $photo ? asset('storage/'.$photo->path) : asset('img/champ-manioc.jpg') }}" alt="{{ $offer->product_name }}" class="size-full object-cover">
        @if ($offer->quality_grade)
            <span class="absolute start-3 top-3"><x-filament::badge color="success">{{ $offer->quality_grade }}</x-filament::badge></span>
        @endif
    </a>
    <div class="flex flex-1 flex-col gap-2 p-4">
        <a href="{{ route('products.show', $offer) }}" class="font-semibold text-gray-950 hover:text-primary-600 dark:text-white">
            {{ $offer->product_name }}@if ($offer->variety)<span class="font-normal text-gray-500"> · {{ $offer->variety }}</span>@endif
        </a>
        <p class="flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400">
            <x-filament::icon icon="heroicon-m-map-pin" class="size-4" />
            {{ $offer->producerProfile->zone }} · {{ $offer->producerProfile->business_name }}
            @if ($offer->producerProfile->isVerified())
                <x-filament::icon icon="heroicon-m-check-badge" class="size-4 text-primary-600" />
            @endif
        </p>
        <p class="mt-auto">
            <span class="text-lg font-bold text-gray-950 dark:text-white">{{ $displayPrice ? number_format((int) $displayPrice, 0, ',', ' ').' FCFA' : 'Prix à convenir' }}</span>
            <span class="text-xs text-gray-500">/ {{ $offer->unit->label() }}</span>
        </p>
        <p class="text-xs text-gray-500 dark:text-gray-400">
            Disponible {{ $qty($offer->quantity) }} {{ $offer->unit->label() }}
            @if ($offer->min_order_quantity) · minimum {{ $qty($offer->min_order_quantity) }} {{ $offer->unit->label() }} @endif
        </p>
    </div>
    @if ($actions)
        <div class="grid grid-cols-2 gap-2 border-t border-gray-100 p-3 dark:border-white/5">
            <x-filament::button size="sm" color="gray" outlined tag="a" :href="\App\Filament\Espace\Pages\ContactOffer::getUrl(['offer' => $offer])">Demander un devis</x-filament::button>
            <x-filament::button size="sm" tag="a" :href="\App\Filament\Espace\Pages\OrderOffer::getUrl(['offer' => $offer])">Commander</x-filament::button>
        </div>
    @endif
</article>
