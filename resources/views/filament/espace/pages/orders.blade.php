@php
    use App\Filament\Espace\Pages\CropOrderDetail;
    use App\Filament\Espace\Pages\Orders;
    $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ',');
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
@endphp
<x-filament-panels::page>
    @if ($payments->isNotEmpty())
        <x-filament::section heading="Paiements de mes achats" icon="heroicon-o-banknotes">
            @include('filament.espace.partials.payments-table', ['payments' => $payments])
        </x-filament::section>
    @endif

    @if ($orders->isNotEmpty())
        <x-filament::section heading="Mes achats (boutique et annonces)" icon="heroicon-o-shopping-bag">
            <x-espace::table :headers="['Réf.', 'Article', 'Livraison', 'Paiement', 'Total', 'Statut']" class="!shadow-none !ring-0">
                @foreach ($orders as $order)
                    @php $mode = $order->payment_mode->value; @endphp
                    <tr wire:key="ord-{{ $order->id }}">
                        <td class="px-4 py-3 font-semibold text-gray-950 dark:text-white">{{ $order->reference }}</td>
                        <td class="px-4 py-3 font-medium text-gray-950 dark:text-white">{{ $order->item_label }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $order->delivery_city ?: '—' }}</td>
                        <td class="px-4 py-3"><x-filament::badge :color="$mode === 'on_delivery' ? 'warning' : ($mode === 'direct' ? 'gray' : 'info')">{{ $order->payment_mode->label() }}</x-filament::badge></td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $order->total() > 0 ? $fcfa($order->total()) : 'à convenir' }}</td>
                        <td class="px-4 py-3"><x-espace::status :status="$order->status" /></td>
                    </tr>
                @endforeach
            </x-espace::table>
            @if ($orders->contains(fn ($o) => $o->isPayOnDelivery() && $o->status->isOpen()))
                <p class="mt-3 text-xs text-gray-500">Pour les commandes « à la livraison », préparez le montant en espèces ou mobile money à la réception.</p>
            @endif
            @if ($orders->contains(fn ($o) => $o->payment_mode->value === 'direct' && $o->status->isOpen()))
                <p class="mt-1 text-xs text-gray-500">Pour les demandes aux producteurs, le vendeur vous contacte pour convenir du prix et de la livraison.</p>
            @endif
        </x-filament::section>
    @endif

    @if ($payments->isEmpty() && $orders->isEmpty() && ! $isProducer && ! $isBuyer)
        <x-espace::empty icon="heroicon-o-shopping-cart" heading="Aucun achat pour l'instant." />
    @endif

    @foreach (array_filter(['producer' => $isProducer, 'buyer' => $isBuyer]) as $side => $_)
        @php
            $isProducerSide = $side === 'producer';
            $filterProperty = $isProducerSide ? 'producerOrderFilter' : 'buyerOrderFilter';
            $currentFilter = $isProducerSide ? $producerOrderFilter : $buyerOrderFilter;
            $list = $isProducerSide ? $producerOrders : $buyerOrders;
            $tabs = $isProducerSide ? Orders::GROUP_LABELS : ['tous' => 'Toutes'] + Orders::GROUP_LABELS;
        @endphp
        <x-filament::section :heading="$isProducerSide ? 'Anciennes commandes reçues (producteur)' : 'Anciennes commandes aux producteurs (acheteur)'" :icon="$isProducerSide ? 'heroicon-o-inbox-arrow-down' : 'heroicon-o-truck'">
            <div class="flex flex-col gap-4">
                <x-filament::tabs :label="$isProducerSide ? 'Commandes reçues' : 'Commandes passées'">
                    @foreach ($tabs as $value => $label)
                        <x-filament::tabs.item :active="$currentFilter === $value" wire:click="$set('{{ $filterProperty }}', '{{ $value }}')">{{ $label }}</x-filament::tabs.item>
                    @endforeach
                </x-filament::tabs>

                <x-espace::table :headers="['Produit', $isProducerSide ? 'Acheteur' : 'Producteur', 'Quantité', 'Statut', '']" class="!shadow-none">
                    @forelse ($list as $cropOrder)
                        <tr wire:key="{{ $side }}-crop-order-{{ $cropOrder->id }}">
                            <td class="px-4 py-3 font-medium text-gray-950 dark:text-white">{{ $cropOrder->product_name }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ $isProducerSide ? ($cropOrder->buyerProfile->company_name ?: 'Acheteur') : $cropOrder->producerProfile->business_name }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ $qty($cropOrder->requested_quantity) }} {{ $cropOrder->requested_unit }}</td>
                            <td class="px-4 py-3"><x-espace::status :status="$cropOrder->status" /></td>
                            <td class="px-4 py-3 text-end"><x-filament::link :href="CropOrderDetail::getUrl(['cropOrder' => $cropOrder])" size="sm">Voir</x-filament::link></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">Aucune commande dans cette catégorie.</td></tr>
                    @endforelse
                </x-espace::table>

                @if ($list->hasPages())
                    <x-filament::pagination :paginator="$list" />
                @endif
            </div>
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
