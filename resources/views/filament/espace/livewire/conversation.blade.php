{{--
  Fil de discussion d'une demande. Tout texte passe par {{ }} (échappé) ; displayBody()
  masque les coordonnées détectées pour les parties, jamais pour l'admin qui modère.
--}}
@php
    $cr = $connectionRequest;
    $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ',');
    $unitLabel = fn ($v) => \App\Enums\CropUnit::tryFrom((string) $v)?->label();
@endphp
<div wire:poll.5s class="flex h-full min-h-0 flex-col">

    <div class="flex-1 space-y-3 overflow-y-auto p-4 sm:p-5"
         x-data
         x-init="$el.scrollTop = $el.scrollHeight"
         x-on:chat-scroll.window="$nextTick(() => $el.scrollTop = $el.scrollHeight)">

        {{-- Termes indiqués dès le premier contact, tant qu'aucune vraie proposition n'existe. --}}
        @if ($cr->initial_proposal_terms && ! $latestProposalId)
            @php $ip = $cr->initial_proposal_terms; @endphp
            <div class="flex items-start gap-2 rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-600 dark:bg-white/5 dark:text-gray-400">
                <x-filament::icon icon="heroicon-m-clock" class="mt-0.5 size-4 shrink-0" />
                <span>
                    <b class="text-gray-800 dark:text-gray-200">{{ $cr->requester->name }}</b> propose {{ $qty($ip['quantity']) }} {{ $unitLabel($ip['unit'] ?? '') }}
                    @if (! empty($ip['price_total'])) pour {{ number_format($ip['price_total'], 0, ',', ' ') }} FCFA @endif
                    — transmis comme une vraie proposition dès l'acceptation de la demande.
                </span>
            </div>
        @endif

        @forelse ($messages as $chatMessage)
            @php
                $mine = $chatMessage->sender_id === auth()->id();
                $isLatestProposal = $chatMessage->isProposal() && $chatMessage->id === $latestProposalId;
                $text = $chatMessage->displayBody($isModerating);
            @endphp
            <div @class(['flex', 'justify-end' => $mine])>
                <div @class([
                    'max-w-[85%] rounded-2xl px-4 py-2.5 text-sm shadow-sm sm:max-w-[70%]',
                    'rounded-br-md bg-primary-600 text-white' => $mine && ! $chatMessage->isProposal(),
                    'rounded-bl-md bg-white text-gray-800 ring-1 ring-gray-950/5 dark:bg-gray-800 dark:text-gray-100 dark:ring-white/10' => ! $mine && ! $chatMessage->isProposal(),
                    'border-2 border-primary-500 bg-primary-50 text-gray-900 dark:bg-primary-500/10 dark:text-gray-100' => $chatMessage->isProposal(),
                ])>
                    @if ($chatMessage->isProposal())
                        @php $terms = $chatMessage->proposal_terms ?? []; @endphp
                        <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-primary-700 dark:text-primary-400">
                            <x-filament::icon icon="heroicon-m-cube" class="size-4" /> Proposition
                        </p>
                        <p class="mt-1 text-base font-bold">
                            {{ $qty($terms['quantity'] ?? 0) }} {{ $unitLabel($terms['unit'] ?? '') }}
                            @if (! empty($terms['price_total']))
                                <span class="block text-primary-700 dark:text-primary-400">{{ number_format($terms['price_total'], 0, ',', ' ') }} FCFA</span>
                            @endif
                        </p>
                        @if ($text !== '')
                            <p class="mt-1 whitespace-pre-line">{{ $text }}</p>
                        @endif
                    @else
                        <p class="whitespace-pre-line">{{ $text }}</p>
                    @endif

                    @if ($isModerating && $chatMessage->contains_flagged_content)
                        <p class="mt-1.5 text-xs font-semibold text-warning-700 dark:text-warning-400">⚠ Coordonnée détectée ({{ implode(', ', array_keys($chatMessage->flagged_patterns ?? [])) }})</p>
                    @endif

                    <p @class(['mt-1 text-[0.7rem]', 'text-white/75' => $mine && ! $chatMessage->isProposal(), 'text-gray-500 dark:text-gray-400' => ! $mine || $chatMessage->isProposal()])>
                        {{ $chatMessage->sender->name }} · {{ $chatMessage->created_at->translatedFormat('d/m H:i') }}
                    </p>

                    @if ($isLatestProposal)
                        <div class="mt-2 flex flex-wrap items-center gap-2 border-t border-primary-200 pt-2 dark:border-primary-500/30">
                            @if ($this->acceptProposalAction->isVisible() || $this->refuseProposalAction->isVisible())
                                <x-espace::action :action="$this->acceptProposalAction" />
                                <x-espace::action :action="$this->refuseProposalAction" />
                            @elseif ($cr->status->value === 'proposition')
                                <span class="text-xs text-gray-500">En attente de réponse…</span>
                            @else
                                <span class="text-xs text-gray-500">{{ $cr->status->label() }}</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="flex h-full items-center justify-center py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                Aucun message pour l'instant — lancez la conversation.
            </div>
        @endforelse
    </div>

    @if ($canSend)
        <form wire:submit="send" class="flex items-end gap-2 border-t border-gray-200 bg-gray-50 p-3 dark:border-white/10 dark:bg-white/5">
            <x-espace::action :action="$this->proposeAction" />
            <div class="flex-1">
                <x-filament::input.wrapper :valid="! $errors->has('body')">
                    <textarea wire:model="body" rows="1" maxlength="{{ \App\Actions\SendConversationMessage::MAX_LENGTH }}"
                              placeholder="Écrire un message…" aria-label="Message"
                              x-on:keydown.enter.exact.prevent="$wire.send()"
                              class="block max-h-40 w-full resize-y border-none bg-transparent px-3 py-2 text-base text-gray-950 placeholder:text-gray-400 focus:ring-0 sm:text-sm dark:text-white"></textarea>
                </x-filament::input.wrapper>
                @error('body') <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p> @enderror
            </div>
            <x-filament::button type="submit" icon="heroicon-m-paper-airplane" wire:target="send" :label-sr-only="true" aria-label="Envoyer">Envoyer</x-filament::button>
        </form>
    @endif

    <x-filament-actions::modals />
</div>
