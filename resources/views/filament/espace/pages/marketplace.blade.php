@php use App\Filament\Espace\Pages\ListingCheckout; use App\Filament\Espace\Pages\ShopCheckout; @endphp
<x-filament-panels::page>
    <x-filament::section heading="Boutique officielle" description="Intrants et matériel vendus par Le Roi du Manioc." icon="heroicon-o-building-storefront">
        @if ($products->isEmpty())
            <p class="text-sm text-gray-500">La boutique est vide pour le moment.</p>
        @else
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($products as $product)
                    <article class="flex gap-4 rounded-lg p-4 ring-1 ring-gray-950/5 dark:ring-white/10" wire:key="prod-{{ $product->id }}">
                        @if ($product->imageUrl())
                            <img src="{{ $product->imageUrl() }}" alt="" class="size-20 shrink-0 rounded-lg object-cover">
                        @endif
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <p class="font-semibold text-gray-950 dark:text-white">{{ $product->name }}</p>
                            <p class="text-sm font-bold text-primary-600">{{ number_format($product->price, 0, ',', ' ') }} FCFA</p>
                            <p class="text-xs text-gray-500">{{ $product->stock > 0 ? 'En stock' : 'Rupture de stock' }}</p>
                            <div class="mt-auto pt-2">
                                @if ($product->stock > 0)
                                    <x-filament::button size="sm" tag="a" :href="ShopCheckout::getUrl(['product' => $product])" icon="heroicon-m-shopping-cart">Commander</x-filament::button>
                                @else
                                    <x-filament::button size="sm" color="gray" disabled>Rupture</x-filament::button>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </x-filament::section>

    <x-filament::section heading="Annonces des producteurs" description="Le règlement et la livraison se font directement avec le vendeur." icon="heroicon-o-megaphone">
        @if ($listings->isEmpty())
            <p class="text-sm text-gray-500">Aucune annonce publiée pour le moment.</p>
        @else
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($listings as $listing)
                    <article class="flex flex-col gap-2 rounded-lg p-4 ring-1 ring-gray-950/5 dark:ring-white/10" wire:key="listing-{{ $listing->id }}">
                        <x-filament::badge color="gray" class="self-start">{{ $listing->type }}</x-filament::badge>
                        <p class="font-semibold text-gray-950 dark:text-white">{{ $listing->title }}</p>
                        <p class="text-xs text-gray-500">{{ $listing->location }} · {{ $listing->seller?->name ?? $listing->seller_name }}</p>
                        <div class="mt-auto flex items-center justify-between gap-3 pt-2">
                            <span class="font-bold text-gray-950 dark:text-white">{{ $listing->price_label }}</span>
                            <x-filament::button size="sm" tag="a" :href="ListingCheckout::getUrl(['listing' => $listing])">Commander</x-filament::button>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
