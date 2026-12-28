@php use App\Filament\Espace\Pages\ConnectionRequestDetail; use App\Enums\CropUnit; @endphp
<x-filament-panels::page>
    @if ($quotes->isEmpty())
        <x-espace::empty icon="heroicon-o-scale" heading="Aucun producteur n'a encore répondu à ce besoin."
            description="Votre besoin reste visible sur le catalogue public tant qu'il est ouvert." />
    @else
        <x-espace::table :headers="['Producteur', 'Quantité proposée', 'Prix proposé', 'Statut', '']">
            @foreach ($quotes as $quote)
                @php $request = $quote['request']; @endphp
                <tr wire:key="quote-{{ $request->id }}">
                    <td class="px-4 py-3 font-semibold text-gray-950 dark:text-white">{{ $request->producerProfile->business_name }}</td>
                    <td class="px-4 py-3 text-gray-700 dark:text-gray-200">
                        {{ $quote['quantity'] !== null ? rtrim(rtrim(number_format((float) $quote['quantity'], 2, ',', ' '), '0'), ',').' '.(CropUnit::tryFrom((string) $quote['unit'])?->label() ?? $quote['unit']) : '—' }}
                    </td>
                    <td class="px-4 py-3 font-medium text-gray-950 dark:text-white">
                        {{ $quote['priceTotal'] !== null ? number_format((int) $quote['priceTotal'], 0, ',', ' ').' FCFA' : 'À convenir' }}
                    </td>
                    <td class="px-4 py-3"><x-espace::status :status="$request->status" /></td>
                    <td class="px-4 py-3 text-end"><x-filament::button size="sm" color="gray" tag="a" :href="ConnectionRequestDetail::getUrl(['connectionRequest' => $request])">Voir le fil</x-filament::button></td>
                </tr>
            @endforeach
        </x-espace::table>
    @endif
</x-filament-panels::page>
