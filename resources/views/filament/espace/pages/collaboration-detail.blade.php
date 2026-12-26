<x-filament-panels::page>
    <div class="grid gap-6">
        <div class="flex flex-wrap items-center gap-3">
            <x-espace::status :status="$c->status" />
            @if ($connectionRequestUrl)
                <x-filament::link :href="$connectionRequestUrl" icon="heroicon-m-chat-bubble-left-right" size="sm">Revoir la discussion</x-filament::link>
            @endif
        </div>

        @if ($isViewerAdmin)
            <x-espace::admin-banner :back-url="$adminBackUrl" back-label="Retour aux collaborations">
                Vous n'êtes ni le producteur ni l'acheteur ici. Vous pouvez uniquement signaler un litige.
            </x-espace::admin-banner>
        @endif

        @if ($c->status->value === 'litige')
            <x-espace::callout><p class="font-semibold">Cette collaboration fait l'objet d'un litige signalé par l'équipe.</p></x-espace::callout>
        @elseif ($c->status->value === 'annulee')
            <x-espace::callout icon="heroicon-o-x-circle"><p class="font-semibold">Cette collaboration a été annulée.</p></x-espace::callout>
        @elseif ($c->status->value === 'terminee')
            <x-espace::callout color="success" icon="heroicon-o-check-badge"><p class="font-semibold">Collaboration terminée — merci ! Pensez à laisser une évaluation.</p></x-espace::callout>
        @endif

        <x-filament::section heading="Progression" icon="heroicon-o-map">
            <x-espace::stepper :steps="$steps" :furthest="$currentIndex" :current="$currentIndex" />
        </x-filament::section>

        <div class="grid items-start gap-6 lg:grid-cols-3">
            {{-- Accord --}}
            <x-filament::section heading="Accord" icon="heroicon-o-document-text">
                <x-espace::order-summary
                    :product="$c->agreed_product"
                    :quantity="$c->agreed_quantity"
                    :unit="$unitLabel"
                    :price-total="$c->agreed_price_total"
                    :producer-name="$c->producerProfile->business_name"
                    :buyer-name="$c->buyerProfile->company_name ?: 'Acheteur'"
                    :date="$c->started_at"
                    :printable="true" />

                @if ($c->terms_note)
                    <p class="mt-5 text-xs font-semibold uppercase tracking-wide text-gray-500">Ce qui a été convenu</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $c->terms_note }}</p>
                @endif

                <div class="mt-5 flex flex-wrap gap-2 empty:hidden">
                    <x-espace::action :action="$this->cancelAction" />
                    <x-espace::action :action="$this->markDisputedAction" />
                </div>
            </x-filament::section>

            {{-- Paiement --}}
            <x-filament::section heading="Paiement" icon="heroicon-o-banknotes">
                @forelse ($payments as $payment)
                    <div class="flex items-start justify-between gap-3 border-b border-gray-100 py-2.5 first:pt-0 last:border-b-0 dark:border-white/5">
                        <div class="text-sm">
                            <p class="font-semibold text-gray-950 dark:text-white">{{ number_format($payment->amount_declared, 0, ',', ' ') }} FCFA</p>
                            <p class="text-gray-500">{{ $payment->method }} · {{ $payment->created_at->translatedFormat('d/m/Y') }}</p>
                            @if ($payment->note)
                                <p class="mt-1 whitespace-pre-line text-xs text-gray-500">{{ $payment->note }}</p>
                            @endif
                        </div>
                        <x-espace::status :status="$payment->status" />
                    </div>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">Aucun paiement déclaré pour l'instant.</p>
                @endforelse

                @if ($this->confirmPaymentAction->isVisible())
                    <p class="mt-4 rounded-lg bg-warning-50 px-3 py-2 text-xs font-medium text-warning-800 dark:bg-warning-500/10 dark:text-warning-300">⚠️ {{ \App\Filament\Espace\Pages\CollaborationDetail::PAYMENT_DISCLAIMER }}</p>
                @endif

                <div class="mt-4 flex flex-wrap gap-2 empty:hidden">
                    <x-espace::action :action="$this->declarePaymentAction" />
                    <x-espace::action :action="$this->confirmPaymentAction" />
                    <x-espace::action :action="$this->contestPaymentAction" />
                </div>
            </x-filament::section>

            {{-- Livraison --}}
            <x-filament::section heading="Livraison" icon="heroicon-o-truck">
                <x-espace::stepper :steps="$deliverySteps" :furthest="$deliveryIndex" :current="$deliveryIndex" />

                <div class="mt-4 flex flex-wrap gap-2 empty:hidden">
                    <x-espace::action :action="$this->markDeliveryInProgressAction" />
                    <x-espace::action :action="$this->markDeliveryDoneAction" />
                    <x-espace::action :action="$this->markDeliveryReceivedAction" />
                </div>
            </x-filament::section>
        </div>

        @if ($c->status->value === 'terminee')
            @livewire(\App\Filament\Espace\Livewire\ReviewPanel::class, ['subject' => $c], key('review-collaboration-'.$c->id))
        @endif
    </div>
</x-filament-panels::page>
