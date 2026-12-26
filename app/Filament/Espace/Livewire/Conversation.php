<?php

namespace App\Filament\Espace\Livewire;

use App\Actions\SendConnectionProposal;
use App\Actions\SendConversationMessage;
use App\Enums\CropUnit;
use App\Models\ConnectionRequest;
use App\Models\Conversation as ConversationModel;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Discussion d'une demande de mise en relation dans « Mon espace » (façon WhatsApp),
 * avec les propositions structurées (quantité / unité / prix) et leur acceptation ou refus
 * directement sur la carte. Même logique que `App\Livewire\Connect\Conversation` (ancien
 * espace) : messages via `SendConversationMessage`, propositions via
 * `SendConnectionProposal`, transitions du modèle derrière les mêmes abilities.
 *
 * Coordonnées masquées à l'affichage pour les deux parties (§16), texte réel visible pour
 * l'admin qui modère ; un tiers qui atteindrait ce composant ne voit aucun message.
 */
class Conversation extends Component implements HasActions, HasSchemas
{
    use AuthorizesRequests;
    use InteractsWithActions;
    use InteractsWithSchemas;

    public ConnectionRequest $connectionRequest;

    public string $body = '';

    public function mount(ConnectionRequest $connectionRequest): void
    {
        $this->connectionRequest = $connectionRequest;
    }

    public function send(): void
    {
        $this->validate(['body' => ['required', 'string', 'max:'.SendConversationMessage::MAX_LENGTH]], [], ['body' => 'message']);

        try {
            app(SendConversationMessage::class)->handle(Auth::user(), $this->connectionRequest, $this->body);
        } catch (ValidationException $e) {
            $this->addError('body', $e->validator->errors()->first());

            return;
        }

        $this->reset('body');
        $this->dispatch('chat-scroll');
    }

    public function proposeAction(): Action
    {
        $target = $this->connectionRequest->crop_offer_id ? $this->connectionRequest->cropOffer : $this->connectionRequest->buyerNeed;

        return Action::make('propose')
            ->label('Proposer')
            ->icon('heroicon-m-plus')
            ->color('gray')
            ->visible(fn (): bool => $this->connectionRequest->canProposeBy(Auth::user()))
            ->modalHeading('Faire une proposition')
            ->modalDescription('L\'autre partie pourra l\'accepter (la collaboration est alors confirmée) ou la refuser.')
            ->modalSubmitActionLabel('Envoyer la proposition')
            ->fillForm(['unit' => $target?->unit?->value ?? CropUnit::Kg->value])
            ->schema([
                Grid::make(['default' => 1, 'sm' => 2])->schema([
                    TextInput::make('quantity')
                        ->label('Quantité')
                        ->numeric()
                        ->minValue(0.01)
                        ->required(),
                    Select::make('unit')
                        ->label('Unité')
                        ->options(collect(CropUnit::cases())->mapWithKeys(fn (CropUnit $u) => [$u->value => $u->label()])->all())
                        ->required()
                        ->native(false),
                ]),
                TextInput::make('price_total')
                    ->label('Prix total (facultatif)')
                    ->integer()
                    ->minValue(1)
                    ->suffix('FCFA'),
                Textarea::make('note')
                    ->label('Note (facultatif)')
                    ->placeholder('Précisions sur votre proposition…')
                    ->rows(2)
                    ->maxLength(1000),
            ])
            ->action(function (array $data, Action $action): void {
                try {
                    app(SendConnectionProposal::class)->handle(
                        Auth::user(),
                        $this->connectionRequest,
                        (float) $data['quantity'],
                        $data['unit'],
                        filled($data['price_total'] ?? null) ? (int) $data['price_total'] : null,
                        filled($data['note'] ?? null) ? $data['note'] : null,
                    );
                } catch (ValidationException $e) {
                    Notification::make()->title($e->validator->errors()->first())->danger()->send();
                    $action->halt();
                }

                $this->connectionRequest->refresh();
                Notification::make()->title('Proposition envoyée.')->success()->send();
                $this->dispatch('connection-request-updated');
                $this->dispatch('chat-scroll');
            });
    }

    public function acceptProposalAction(): Action
    {
        return Action::make('acceptProposal')
            ->label('Accepter')
            ->icon('heroicon-m-check')
            ->color('success')
            ->size('sm')
            ->visible(fn (): bool => $this->connectionRequest->canConfirmCollaborationBy(Auth::user()))
            ->requiresConfirmation()
            ->modalHeading('Accepter cette proposition ?')
            ->modalDescription("L'accord est conclu avec ces termes. Vous pourrez ensuite vous écrire sur WhatsApp pour le paiement et la livraison.")
            ->modalSubmitActionLabel('Accepter')
            ->action(function (): void {
                $this->authorize('confirmCollaboration', $this->connectionRequest);

                if ($this->connectionRequest->confirmCollaboration(Auth::user())) {
                    Notification::make()->title('Accord conclu !')->success()->send();
                }

                $this->connectionRequest->refresh();
                $this->dispatch('connection-request-updated');
            });
    }

    public function refuseProposalAction(): Action
    {
        return Action::make('refuseProposal')
            ->label('Refuser')
            ->icon('heroicon-m-x-mark')
            ->color('danger')
            ->size('sm')
            ->visible(fn (): bool => $this->connectionRequest->canBeRefusedBy(Auth::user()))
            ->requiresConfirmation()
            ->modalHeading('Refuser cette proposition ?')
            ->modalDescription('La demande sera close.')
            ->modalSubmitActionLabel('Refuser')
            ->action(function (): void {
                $this->authorize('refuse', $this->connectionRequest);

                if ($this->connectionRequest->refuse(Auth::user())) {
                    Notification::make()->title('Proposition refusée — la demande est close.')->success()->send();
                }

                $this->connectionRequest->refresh();
                $this->dispatch('connection-request-updated');
            });
    }

    public function render()
    {
        $user = Auth::user();
        $cr = $this->connectionRequest;
        $canView = $cr->isParty($user) || $user->isAdmin();

        // Requête directe (pas la relation `conversation`, mise en cache à null avant le
        // tout premier message et qui resterait figée pour la vie du composant).
        $messages = $canView
            ? ConversationModel::where('connection_request_id', $cr->id)
                ->first()
                ?->messages()->with('sender')->oldest()->get() ?? collect()
            : collect();

        return view('filament.espace.livewire.conversation', [
            'messages' => $messages,
            'canSend' => $cr->isParty($user),
            'isModerating' => $user->isAdmin() && ! $cr->isParty($user),
            // Une seule proposition peut être « en cours » : la machine à états ne permet
            // pas de reproposer depuis `proposition` — la dernière carte EST la proposition
            // en cours tant que le statut reste `proposition`.
            'latestProposalId' => $messages->where('type', 'proposition')->last()?->id,
        ]);
    }
}
