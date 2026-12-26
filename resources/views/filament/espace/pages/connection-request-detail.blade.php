{{--
  Page unique d'une affaire : Demande → Discussion → Accord → Reçu. À gauche la discussion,
  à droite les étapes, le résumé et — une fois d'accord — le contact WhatsApp. Les boutons
  d'action (accepter, refuser, j'ai bien reçu…) sont dans l'en-tête de la page.
--}}
<x-filament-panels::page>
    <div class="grid gap-6">
        @if ($isViewerAdmin)
            <x-espace::admin-banner :back-url="$adminBackUrl" back-label="Retour aux demandes">
                Vous consultez cette affaire sans être ni le producteur ni l'acheteur concerné.
            </x-espace::admin-banner>
        @endif

        @if ($nextStep)
            <x-espace::callout
                :color="$terminal ? 'danger' : ($stageIndex === 3 ? 'success' : 'info')"
                :icon="$terminal ? 'heroicon-o-x-circle' : ($stageIndex === 3 ? 'heroicon-o-check-badge' : 'heroicon-o-arrow-right-circle')">
                <p class="font-semibold">{{ $nextStep }}</p>
                @if ($whatsappUrl)
                    <x-filament::button tag="a" :href="$whatsappUrl" target="_blank" rel="noopener" color="success" size="sm" icon="heroicon-m-chat-bubble-oval-left-ellipsis">
                        {{ $otherPartyLabel === 'le producteur' ? 'Écrire au producteur' : 'Écrire à l\'acheteur' }} sur WhatsApp
                    </x-filament::button>
                @elseif ($agreement && $agreement->status->value === 'en_cours' && ! $isViewerAdmin)
                    <p class="text-sm text-gray-600 dark:text-gray-400">L'autre partie n'a pas de numéro de téléphone : continuez dans la discussion.</p>
                @endif
            </x-espace::callout>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            {{-- Discussion en plein cadre, propositions comprises --}}
            <div class="flex h-[34rem] flex-col overflow-hidden rounded-xl bg-gray-50/60 shadow-sm ring-1 ring-gray-950/5 lg:h-[calc(100vh-17rem)] dark:bg-gray-900 dark:ring-white/10">
                <div class="flex items-center gap-2 border-b border-gray-200 bg-white px-4 py-3 dark:border-white/10 dark:bg-gray-900">
                    <x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="size-5 text-primary-600" />
                    <h2 class="text-sm font-semibold text-gray-950 dark:text-white">Discussion</h2>
                    <span class="ms-auto text-xs text-gray-500">Numéros et e-mails sont masqués ici. WhatsApp s'ouvre après l'accord.</span>
                </div>
                <div class="min-h-0 flex-1">
                    @livewire(\App\Filament\Espace\Livewire\Conversation::class, ['connectionRequest' => $cr], key('conversation-'.$cr->id))
                </div>
            </div>

            <div class="grid gap-6">
                <x-filament::section heading="Les étapes" icon="heroicon-o-map">
                    <x-espace::stepper :steps="$steps" :furthest="$stageIndex" :current="$terminal ? null : $stageIndex" :terminal="$terminal" />
                </x-filament::section>

                <x-filament::section :heading="$agreement ? 'Votre accord' : 'Résumé'" icon="heroicon-o-clipboard-document-list">
                    <x-espace::order-summary :product="$summary['product']" :quantity="$summary['quantity']" :unit="$summary['unit']"
                        :price-total="$summary['priceTotal']" :zone="$summary['zone']" :producer-name="$summary['producerName']" :buyer-name="$summary['buyerName']" />
                </x-filament::section>
            </div>
        </div>

        @if ($agreement && $agreement->status->value === 'terminee')
            @livewire(\App\Filament\Espace\Livewire\ReviewPanel::class, ['subject' => $agreement], key('review-collaboration-'.$agreement->id))
        @endif
    </div>
</x-filament-panels::page>
