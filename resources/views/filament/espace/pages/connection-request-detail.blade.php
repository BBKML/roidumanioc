<x-filament-panels::page>
    <div class="grid gap-6">
        <div class="flex flex-wrap items-center gap-3">
            <x-espace::status :status="$cr->status" />
        </div>

        @if ($isViewerAdmin)
            <x-espace::admin-banner :back-url="$adminBackUrl" back-label="Retour aux demandes">
                Vous consultez cette demande sans être ni le producteur ni l'acheteur concerné.
            </x-espace::admin-banner>
        @endif

        @if ($isTerminalNegative)
            <x-espace::callout icon="heroicon-o-x-circle">
                <p class="font-semibold">Cette demande est {{ $cr->status === \App\Enums\ConnectionRequestStatus::Annulee ? 'annulée' : 'refusée' }}.</p>
            </x-espace::callout>
        @endif

        @if ($collaboration)
            <x-espace::callout color="success" icon="heroicon-o-hand-thumb-up">
                <p class="font-semibold">Collaboration confirmée — suivez l'accord, le paiement et la livraison.</p>
                <x-filament::button tag="a" color="success" size="sm" icon="heroicon-m-arrow-right" icon-position="after"
                    :href="\App\Filament\Espace\Pages\CollaborationDetail::getUrl(['collaboration' => $collaboration])">
                    Voir ma collaboration
                </x-filament::button>
            </x-espace::callout>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            {{-- Discussion en plein cadre, propositions comprises --}}
            <div class="flex h-[34rem] flex-col overflow-hidden rounded-xl bg-gray-50/60 shadow-sm ring-1 ring-gray-950/5 lg:h-[calc(100vh-15rem)] dark:bg-gray-900 dark:ring-white/10">
                <div class="flex items-center gap-2 border-b border-gray-200 bg-white px-4 py-3 dark:border-white/10 dark:bg-gray-900">
                    <x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="size-5 text-primary-600" />
                    <h2 class="text-sm font-semibold text-gray-950 dark:text-white">Discussion</h2>
                    <span class="ms-auto text-xs text-gray-500">Vos coordonnées ne sont jamais partagées automatiquement.</span>
                </div>
                <div class="min-h-0 flex-1">
                    @livewire(\App\Filament\Espace\Livewire\Conversation::class, ['connectionRequest' => $cr], key('conversation-'.$cr->id))
                </div>
            </div>

            <div class="grid gap-6">
                <x-filament::section heading="Progression" icon="heroicon-o-map">
                    <x-espace::stepper :steps="$steps" :furthest="$furthestIndex" :current="$currentIndex" :terminal="$terminal" />
                </x-filament::section>

                <x-filament::section heading="Résumé de la commande" icon="heroicon-o-clipboard-document-list">
                    <x-espace::order-summary :product="$summary['product']" :quantity="$summary['quantity']" :unit="$summary['unit']"
                        :price-total="$summary['priceTotal']" :zone="$summary['zone']" :producer-name="$summary['producerName']" :buyer-name="$summary['buyerName']" />
                </x-filament::section>

                <x-filament::section heading="Historique" icon="heroicon-o-clock" collapsible collapsed>
                    <x-espace::history :activities="$activities" :enum="\App\Enums\ConnectionRequestStatus::class" created-label="Demande créée" />
                </x-filament::section>
            </div>
        </div>
    </div>
</x-filament-panels::page>
