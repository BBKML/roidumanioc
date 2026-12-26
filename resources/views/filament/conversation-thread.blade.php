{{-- Fil de discussion en lecture seule (modération). Tout passe par {{ }} : jamais de HTML brut d'un message. --}}
@php
    $conversation = $getRecord();
    $messages = $conversation->messages()->with('sender')->oldest('id')->get();
    $producerUserId = $conversation->connectionRequest?->producerProfile?->user_id;
    $flagLabels = ['telephone' => 'téléphone', 'email' => 'e-mail', 'lien_whatsapp' => 'lien WhatsApp', 'lien_reseau_social' => 'réseau social', 'formule_contact' => 'formule de contact'];
@endphp

<div class="rdm-thread">
    @forelse ($messages as $message)
        @php $fromProducer = $message->sender_id === $producerUserId; @endphp
        <div @class(['rdm-msg', 'is-producer' => $fromProducer, 'is-flagged' => $message->contains_flagged_content])>
            <div class="rdm-msg-meta">
                <strong>{{ $message->sender?->name ?? 'Compte supprimé' }}</strong>
                <span>· {{ $fromProducer ? 'Producteur' : 'Acheteur' }} · {{ $message->created_at?->format('d/m/Y H:i') }}</span>
                @if ($message->isProposal())
                    <span class="rdm-tag">Proposition</span>
                @endif
                @if ($message->contains_flagged_content)
                    <span class="rdm-tag is-danger">Signalé : {{ collect(array_keys($message->flagged_patterns ?? []))->map(fn ($type) => $flagLabels[$type] ?? $type)->implode(', ') ?: 'coordonnées' }}</span>
                @endif
            </div>
            @if ($message->isProposal() && is_array($message->proposal_terms))
                <div class="rdm-msg-terms">
                    @foreach ($message->proposal_terms as $key => $value)
                        @if (filled($value) && is_scalar($value))
                            <span>{{ str_replace('_', ' ', $key) }} : <strong>{{ $value }}</strong></span>
                        @endif
                    @endforeach
                </div>
            @endif
            @if (filled($message->body))
                <div class="rdm-msg-body">{{ $message->displayBody(unmasked: true) }}</div>
            @endif
        </div>
    @empty
        <p class="rdm-muted">Aucun message.</p>
    @endforelse
</div>
