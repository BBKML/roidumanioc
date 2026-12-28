{{-- Tableau des paiements déclarés d'un membre — partagé par « Mes paiements » (formations)
     et « Mes commandes » (achats boutique). --}}
@php
    use App\Filament\Espace\Pages\FormationCheckout;
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
@endphp
<x-espace::table :headers="['Référence', 'Objet', 'Montant', 'Moyen', 'Statut', '']" class="!shadow-none !ring-0">
    @foreach ($payments as $payment)
        <tr wire:key="pay-{{ $payment->id }}">
            <td class="px-4 py-3 font-semibold text-gray-950 dark:text-white">{{ $payment->reference }}</td>
            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                {{ $payment->label }}
                @if ($payment->status->value === 'refuse' && $payment->rejection_reason)
                    <p class="text-xs font-medium text-danger-600">Refusé : {{ $payment->rejection_reason }}</p>
                @endif
            </td>
            <td class="px-4 py-3 whitespace-nowrap text-gray-950 dark:text-white">{{ $fcfa($payment->amount) }}</td>
            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $payment->method->label() }}</td>
            <td class="px-4 py-3"><x-espace::status :status="$payment->status" /></td>
            <td class="px-4 py-3 text-end whitespace-nowrap">
                @if ($payment->proof_path)
                    <x-filament::link :href="route('payments.proof', $payment)" target="_blank" size="sm">Ma capture</x-filament::link>
                @endif
                @if ($payment->status->value === 'refuse' && $payment->enrollment?->formation)
                    <span class="mx-1 text-gray-300">·</span>
                    <x-filament::link :href="FormationCheckout::getUrl(['formation' => $payment->enrollment->formation])" size="sm">Renvoyer</x-filament::link>
                @endif
            </td>
        </tr>
    @endforeach
</x-espace::table>
