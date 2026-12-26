@php use App\Enums\CropOrderStatus; @endphp
<x-filament-panels::page>
    <div class="grid gap-6">
        <div class="flex flex-wrap items-center gap-3">
            <x-espace::status :status="$o->status" />
        </div>

        @if ($isViewerAdmin)
            <x-espace::admin-banner :back-url="$adminBackUrl" back-label="Retour aux commandes">
                Vous consultez cette commande sans être ni le producteur ni l'acheteur concerné.
            </x-espace::admin-banner>
        @endif

        @if ($isTerminalNegative)
            <x-espace::callout icon="heroicon-o-x-circle">
                <p class="font-semibold">
                    Cette commande est {{ $o->status === CropOrderStatus::Annulee ? 'annulée' : 'refusée' }}.
                    @if ($o->status === CropOrderStatus::Refusee && $o->refusal_reason)
                        <span class="font-normal">Motif : {{ $o->refusal_reason }}</span>
                    @endif
                </p>
            </x-espace::callout>
        @elseif ($o->status === CropOrderStatus::Litige)
            <x-espace::callout><p class="font-semibold">Cette commande fait l'objet d'un litige signalé par l'équipe.</p></x-espace::callout>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-3">
            <x-filament::section heading="Progression" icon="heroicon-o-map">
                <x-espace::stepper :steps="$steps" :furthest="$furthestIndex" :current="$currentIndex" :terminal="$terminal" />
            </x-filament::section>

            <x-filament::section heading="Résumé de la commande" icon="heroicon-o-clipboard-document-list">
                <x-espace::order-summary
                    :product="$o->product_name"
                    :quantity="$o->requested_quantity"
                    :unit="$unitLabel"
                    :price-total="$o->total_amount"
                    :zone="$o->delivery_location"
                    :producer-name="$o->producerProfile->business_name"
                    :buyer-name="$o->buyerProfile->company_name ?: 'Acheteur'"
                    :date="$o->desired_date"
                    :extra="['Moyen de paiement' => $o->payment_method, 'Qualité recherchée' => $o->quality_expected]" />

                @if ($o->buyer_message)
                    <p class="mt-5 text-xs font-semibold uppercase tracking-wide text-gray-500">Message de l'acheteur</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $o->buyer_message }}</p>
                @endif
                @if ($o->delivery_notes)
                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-gray-500">Infos de livraison</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $o->delivery_notes }}</p>
                @endif
            </x-filament::section>

            <x-filament::section heading="Prix & livraison" icon="heroicon-o-currency-dollar">
                @if ($this->submitPriceProposalAction->isVisible())
                    <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">Indiquez le prix total du produit et vos frais de livraison. L'acheteur les verra immédiatement et pourra accepter ou refuser.</p>
                    <x-espace::action :action="$this->submitPriceProposalAction" />
                @endif

                @if (in_array($o->status, [CropOrderStatus::PropositionEnvoyee, CropOrderStatus::CommandeConfirmee, CropOrderStatus::Livree], true))
                    <dl class="grid gap-2.5 text-sm">
                        <div class="flex justify-between gap-4"><dt class="text-gray-500">Prix du produit</dt><dd class="font-medium text-gray-950 dark:text-white">{{ $money($o->product_price_total) }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-gray-500">Frais de livraison</dt><dd class="font-medium text-gray-950 dark:text-white">{{ $money($o->delivery_fee_agreed) }}</dd></div>
                        <div class="flex justify-between gap-4 border-t border-gray-200 pt-2.5 dark:border-white/10">
                            <dt class="font-semibold text-gray-950 dark:text-white">{{ $o->status === CropOrderStatus::PropositionEnvoyee ? 'Total' : 'Total (définitif)' }}</dt>
                            <dd class="font-bold text-primary-600 dark:text-primary-400">{{ $money($o->status === CropOrderStatus::PropositionEnvoyee ? $o->product_price_total + $o->delivery_fee_agreed : $o->total_amount) }}</dd>
                        </div>
                        @if ($o->status === CropOrderStatus::PropositionEnvoyee && $o->delivery_conditions_note)
                            <div><dt class="text-gray-500">Note du producteur</dt><dd class="mt-1 whitespace-pre-line text-gray-700 dark:text-gray-300">{{ $o->delivery_conditions_note }}</dd></div>
                        @endif
                    </dl>
                @endif

                @if ($o->status === CropOrderStatus::PropositionEnvoyee)
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($this->acceptPriceProposalAction->isVisible() || $this->refusePriceProposalAction->isVisible())
                            <x-espace::action :action="$this->acceptPriceProposalAction" />
                            <x-espace::action :action="$this->refusePriceProposalAction" />
                        @else
                            <p class="text-sm text-gray-500">En attente de la réponse de l'acheteur…</p>
                        @endif
                    </div>
                @endif

                @if (in_array($o->status, [CropOrderStatus::CommandeConfirmee, CropOrderStatus::Livree], true))
                    <div class="mt-5 grid gap-3 border-t border-gray-200 pt-4 dark:border-white/10">
                        <p class="text-sm font-semibold text-gray-950 dark:text-white">
                            {{ $o->status === CropOrderStatus::Livree ? '✅ Commande livrée.' : '🤝 Livraison organisée directement entre l\'acheteur et le producteur.' }}
                        </p>
                        <div class="flex flex-wrap gap-2">
                            @if ($whatsappLink)
                                <x-filament::button tag="a" color="success" outlined size="sm" icon="heroicon-m-chat-bubble-left-right" :href="$whatsappLink" target="_blank" rel="noopener">
                                    Contacter {{ $isBuyer ? 'le producteur' : 'l\'acheteur' }}
                                </x-filament::button>
                            @endif
                            <x-espace::action :action="$this->markDeliveredAction" />
                        </div>
                    </div>
                @endif

                @if ($o->status === CropOrderStatus::EnAttenteProducteur)
                    <p class="text-sm text-gray-500 dark:text-gray-400">Le producteur doit d'abord accepter la commande, puis il envoie son prix.</p>
                @elseif ($o->status === CropOrderStatus::Acceptee && ! $this->submitPriceProposalAction->isVisible())
                    <p class="text-sm text-gray-500 dark:text-gray-400">Commande acceptée — le producteur prépare son prix.</p>
                @endif
            </x-filament::section>
        </div>

        @if ($o->total_amount)
            <x-filament::section heading="Paiement" icon="heroicon-o-banknotes" description="Réglé directement entre vous — Le Roi du Manioc ne touche pas l'argent.">
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-espace::stat label="Total commande" :value="$money($o->total_amount)" icon="heroicon-o-receipt-percent" />
                    <x-espace::stat label="Payé (confirmé)" :value="$money($amountPaid)" icon="heroicon-o-check-badge" color="info" />
                    <x-espace::stat label="Restant" :value="$money($amountRemaining)" icon="heroicon-o-clock" color="warning" />
                </div>

                <div class="mt-5 grid gap-1">
                    @forelse ($payments as $payment)
                        <div class="flex items-start justify-between gap-3 border-b border-gray-100 py-2.5 last:border-b-0 dark:border-white/5">
                            <div class="text-sm">
                                <p class="font-semibold text-gray-950 dark:text-white">{{ $money($payment->amount_declared) }} · <span class="font-normal text-gray-600 dark:text-gray-400">{{ $payment->method }}</span></p>
                                @if ($payment->note)
                                    <p class="mt-0.5 whitespace-pre-line text-xs text-gray-500">{{ $payment->note }}</p>
                                @endif
                                <p class="text-xs text-gray-500">{{ $payment->created_at->translatedFormat('d/m/Y H:i') }}</p>
                            </div>
                            <x-espace::status :status="$payment->status" />
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 dark:text-gray-400">Aucun paiement déclaré pour l'instant.</p>
                    @endforelse
                </div>

                @if ($this->confirmPaymentAction->isVisible())
                    <p class="mt-4 rounded-lg bg-warning-50 px-3 py-2 text-xs font-medium text-warning-800 dark:bg-warning-500/10 dark:text-warning-300">⚠️ {{ \App\Filament\Espace\Pages\CollaborationDetail::PAYMENT_DISCLAIMER }}</p>
                @endif

                <div class="mt-4 flex flex-wrap gap-2">
                    <x-espace::action :action="$this->declarePaymentAction" />
                    <x-espace::action :action="$this->confirmPaymentAction" />
                    <x-espace::action :action="$this->contestPaymentAction" />
                </div>
            </x-filament::section>
        @endif

        @if ($o->status === CropOrderStatus::Livree)
            @livewire(\App\Filament\Espace\Livewire\ReviewPanel::class, ['subject' => $o], key('review-crop-order-'.$o->id))
        @endif

        @if ($activities->isNotEmpty())
            <x-filament::section heading="Historique" icon="heroicon-o-clock" collapsible collapsed>
                <x-espace::history :activities="$activities" :enum="CropOrderStatus::class" created-label="Commande créée" />
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
