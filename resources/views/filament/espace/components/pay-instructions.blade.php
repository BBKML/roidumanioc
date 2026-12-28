{{--
  Instructions de paiement manuel pour le moyen choisi : compte à créditer (Paramètres de
  paiement), étapes, lien WhatsApp. Même contenu que l'ancien partiel `pay-instructions`.
--}}
@props(['method' => 'wave', 'amount' => 0, 'itemLabel' => ''])

@php
    $settings = \App\Models\PaymentSetting::current();
    $money = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $accounts = [
        'wave' => ['Wave', $settings->wave],
        'orange_money' => ['Orange Money', $settings->orange],
        'mtn_momo' => ['MTN MoMo', $settings->mtn],
        'moov_money' => ['Moov Money', $settings->moov],
        'virement' => [$settings->bank_name ?: 'Virement bancaire', $settings->rib],
        'carte' => ['Carte / International', $settings->intl_link],
    ];
    [$accountLabel, $accountValue] = $accounts[$method] ?? $accounts['wave'];
    $whatsapp = preg_replace('/\D+/', '', (string) $settings->whatsapp);
@endphp

<div {{ $attributes->class('grid gap-4 text-sm') }}>
    @if ($method === 'carte')
        <p class="text-gray-700 dark:text-gray-300">Paiement par <b>carte bancaire</b> (Visa / Mastercard) — pratique depuis l'étranger.</p>
        @if ($accountValue)
            <div>
                <x-filament::button tag="a" :href="$accountValue" target="_blank" rel="noopener" icon="heroicon-m-credit-card">
                    Payer {{ $money($amount) }} par carte
                </x-filament::button>
            </div>
        @endif
        <ol class="list-decimal space-y-1 ps-5 text-gray-600 dark:text-gray-400">
            <li>Réglez sur la page sécurisée.</li>
            <li>Notez bien votre nom dans le motif.</li>
            <li>Revenez ici et déclarez le paiement.</li>
        </ol>
    @else
        <div class="rounded-xl bg-primary-50 px-4 py-3 ring-1 ring-primary-600/10 dark:bg-primary-500/10">
            <div class="text-xs font-medium uppercase tracking-wide text-primary-700 dark:text-primary-400">{{ $accountLabel }}</div>
            <div class="mt-1 font-mono text-lg font-semibold text-gray-950 dark:text-white">{{ $accountValue ?: 'à configurer' }}</div>
        </div>
        <ol class="list-decimal space-y-1 ps-5 text-gray-600 dark:text-gray-400">
            <li>Envoyez <b class="text-gray-950 dark:text-white">{{ $money($amount) }}</b> {{ $method === 'virement' ? 'sur le compte' : 'au numéro' }} ci-dessus via <b>{{ $accountLabel }}</b>.</li>
            <li>Dans le motif du dépôt, mettez votre <b>nom complet</b>.</li>
            <li>Téléversez la capture du reçu dans le formulaire.</li>
        </ol>
        @if ($whatsapp)
            <div>
                <x-filament::button tag="a" color="gray" size="sm" icon="heroicon-m-chat-bubble-left-right" target="_blank" rel="noopener"
                    :href="'https://wa.me/'.$whatsapp.'?text='.rawurlencode('Bonjour, paiement pour : '.$itemLabel)">
                    Une question ? Écrivez-nous sur WhatsApp
                </x-filament::button>
            </div>
        @endif
    @endif
</div>
