{{--
  Résumé façon « bon de commande » (demande, collaboration, commande producteur) — props
  scalaires pour rester réutilisable malgré des modèles différents. Même contenu que
  `<x-adm.order-summary>` de l'ancien espace.
--}}
@props([
    'product',
    'quantity' => null,
    'unit' => null,
    'priceTotal' => null,
    'zone' => null,
    'producerName' => null,
    'buyerName' => null,
    'date' => null,
    'extra' => [],
    'printable' => false,
])

@php
    $rows = array_filter([
        'Produit' => $product,
        'Quantité' => $quantity !== null ? rtrim(rtrim(number_format((float) $quantity, 2, ',', ' '), '0'), ',').' '.$unit : null,
        'Prix total' => $priceTotal ? number_format($priceTotal, 0, ',', ' ').' FCFA' : 'À convenir',
        'Zone' => $zone,
        'Producteur' => $producerName,
        'Acheteur' => $buyerName,
        'Date' => $date instanceof \Carbon\CarbonInterface ? $date->translatedFormat('d F Y') : $date,
        ...$extra,
    ], fn ($v) => filled($v));
@endphp

<dl {{ $attributes->class('grid gap-2.5 text-sm') }}>
    @foreach ($rows as $label => $value)
        <div class="flex justify-between gap-4">
            <dt class="text-gray-500 dark:text-gray-400">{{ $label }}</dt>
            <dd class="text-end font-medium text-gray-950 dark:text-white">{{ $value }}</dd>
        </div>
    @endforeach
</dl>

@if ($printable)
    <div class="mt-4 print:hidden">
        <x-filament::button color="gray" size="sm" icon="heroicon-m-printer" x-on:click="window.print()">Imprimer</x-filament::button>
    </div>
@endif
