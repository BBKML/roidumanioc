<?php

namespace App\Filament\Espace\Pages;

use App\Actions\AcceptConnectionRequest;
use App\Enums\CollaborationStatus;
use App\Enums\ConnectionRequestStatus;
use App\Enums\CropUnit;
use App\Filament\Espace\Support\EspacePage;
use App\Filament\Resources\ConnectionRequests\ConnectionRequestResource;
use App\Models\Collaboration;
use App\Models\ConnectionRequest;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;

/**
 * LA page d'une affaire (`/mon-espace/demandes/{connectionRequest}`), du premier contact à la
 * réception — parcours en 4 étapes : Demande → Discussion → Accord → Reçu
 * (ConnectionRequest::stage()). Discussion en plein cadre (propositions comprises) ; à côté,
 * les étapes, la prochaine chose à faire, le résumé ; une fois d'accord, le bouton WhatsApp
 * (paiement et livraison se règlent entre les deux parties) et « J'ai bien reçu » ; enfin les
 * avis. L'ancienne page « Ma collaboration » renvoie ici.
 *
 * Écran partagé : un admin peut l'ouvrir en lecture seule (supervision), jamais agir à la
 * place d'une partie (`Gate::before` exclut ces abilities). Les transitions sont celles des
 * modèles, derrière `ConnectionRequestPolicy` / `CollaborationPolicy`.
 */
class ConnectionRequestDetail extends EspacePage
{
    use AuthorizesRequests;

    protected static ?string $slug = 'demandes/{connectionRequest}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.espace.pages.connection-request-detail';

    public ConnectionRequest $connectionRequest;

    public function mount(ConnectionRequest $connectionRequest): void
    {
        $this->authorize('view', $connectionRequest);

        $this->connectionRequest = $connectionRequest;
    }

    public function getTitle(): string|Htmlable
    {
        return $this->connectionRequest->productLabel();
    }

    public function getSubheading(): ?string
    {
        $cr = $this->connectionRequest;

        return 'Producteur : '.$cr->producerProfile->business_name.' · Acheteur : '.($cr->buyerProfile->company_name ?: 'Acheteur');
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        $user = Auth::user();
        $cr = $this->connectionRequest;

        $list = match (true) {
            $cr->producerProfile->user_id === $user->id => [ProducerRequests::getUrl() => 'Demandes producteur'],
            $cr->buyerProfile->user_id === $user->id => [BuyerRequests::getUrl() => 'Demandes acheteur'],
            default => [],
        };

        return [...$list, $cr->productLabel()];
    }

    /** Rafraîchit l'état après une action faite depuis la discussion (composant enfant). */
    #[On('connection-request-updated')]
    public function refreshConnectionRequest(): void
    {
        $this->connectionRequest->refresh();
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->acceptAction(),
            $this->confirmCollaborationAction(),
            $this->markReceivedAction(),
            $this->refuseAction(),
            $this->cancelAction(),
            $this->cancelAgreementAction(),
            $this->markDisputedAction(),
        ];
    }

    private function agreement(): ?Collaboration
    {
        return $this->connectionRequest->collaboration;
    }

    /** Étape 4 : seul l'acheteur confirme la réception — ce qui clôt l'affaire. */
    public function markReceivedAction(): Action
    {
        return Action::make('markReceived')
            ->label('J\'ai bien reçu la marchandise')
            ->icon('heroicon-m-check-circle')
            ->color('success')
            ->visible(fn (): bool => (bool) $this->agreement()?->canMarkReceivedBy(Auth::user()))
            ->requiresConfirmation()
            ->modalHeading('Confirmez-vous avoir bien reçu la marchandise ?')
            ->modalDescription('L\'affaire sera terminée et vous pourrez laisser un avis au producteur.')
            ->action(function (): void {
                $agreement = $this->agreement();
                $this->authorize('markReceived', $agreement);

                if ($agreement->markReceived(Auth::user())) {
                    Notification::make()->title('Merci ! Affaire terminée.')->success()->send();
                }

                $this->connectionRequest->refresh();
            });
    }

    public function cancelAgreementAction(): Action
    {
        return Action::make('cancelAgreement')
            ->label('Annuler l\'accord')
            ->icon('heroicon-m-x-mark')
            ->color('danger')
            ->outlined()
            ->visible(fn (): bool => (bool) $this->agreement()?->canBeCancelledBy(Auth::user()))
            ->requiresConfirmation()
            ->modalHeading('Annuler cet accord ?')
            ->modalDescription('À faire seulement si la vente ne se fera pas. L\'autre partie verra l\'accord annulé.')
            ->action(function (): void {
                $agreement = $this->agreement();
                $this->authorize('cancel', $agreement);

                if ($agreement->cancel(Auth::user())) {
                    Notification::make()->title('Accord annulé.')->success()->send();
                }

                $this->connectionRequest->refresh();
            });
    }

    /** Seul pouvoir propre de l'admin sur un accord : le geler en litige (résolu depuis le back-office). */
    public function markDisputedAction(): Action
    {
        return Action::make('markDisputed')
            ->label('Signaler un litige')
            ->icon('heroicon-m-flag')
            ->color('danger')
            ->visible(fn (): bool => Auth::user()->isAdmin()
                && ($agreement = $this->agreement()) !== null
                && ! $agreement->isParty(Auth::user())
                && $agreement->canBeDisputedBy(Auth::user()))
            ->modalHeading('Signaler un litige')
            ->schema([
                Textarea::make('reason')->label('Motif du litige')->required()->maxLength(500)->rows(3),
            ])
            ->action(function (array $data): void {
                $agreement = $this->agreement();
                $this->authorize('markDisputed', $agreement);

                if ($agreement->markDisputed(Auth::user(), $data['reason'])) {
                    Notification::make()->title('Litige signalé.')->success()->send();
                }

                $this->connectionRequest->refresh();
            });
    }

    public function acceptAction(): Action
    {
        return Action::make('accept')
            ->label('Accepter la demande')
            ->icon('heroicon-m-check')
            ->visible(fn (): bool => $this->connectionRequest->canBeAcceptedBy(Auth::user()))
            ->action(function (): void {
                $this->authorize('accept', $this->connectionRequest);

                $result = app(AcceptConnectionRequest::class)->handle(Auth::user(), $this->connectionRequest);

                if ($result !== null) {
                    Notification::make()
                        ->title($result === AcceptConnectionRequest::CONFIRMED
                            ? 'Demande acceptée — accord conclu !'
                            : 'Demande acceptée — vous pouvez discuter.')
                        ->success()
                        ->send();
                }

                $this->connectionRequest->refresh();
            });
    }

    public function confirmCollaborationAction(): Action
    {
        return Action::make('confirmCollaboration')
            ->label('Accepter la proposition')
            ->icon('heroicon-m-hand-thumb-up')
            ->color('success')
            ->visible(fn (): bool => $this->connectionRequest->canConfirmCollaborationBy(Auth::user()))
            ->requiresConfirmation()
            ->modalHeading('Accepter la proposition ?')
            ->modalDescription('La quantité et le prix proposés deviennent votre accord.')
            ->action(function (): void {
                $this->authorize('confirmCollaboration', $this->connectionRequest);

                if ($this->connectionRequest->confirmCollaboration(Auth::user())) {
                    Notification::make()->title('Accord conclu !')->success()->send();
                }

                $this->connectionRequest->refresh();
            });
    }

    public function refuseAction(): Action
    {
        return Action::make('refuse')
            ->label('Refuser')
            ->icon('heroicon-m-x-mark')
            ->color('danger')
            ->outlined()
            ->visible(fn (): bool => $this->connectionRequest->canBeRefusedBy(Auth::user()))
            ->requiresConfirmation()
            ->modalHeading('Refuser cette demande ?')
            ->modalDescription('La demande sera close.')
            ->action(function (): void {
                $this->authorize('refuse', $this->connectionRequest);

                if ($this->connectionRequest->refuse(Auth::user())) {
                    Notification::make()->title('Demande refusée.')->success()->send();
                }

                $this->connectionRequest->refresh();
            });
    }

    public function cancelAction(): Action
    {
        return Action::make('cancel')
            ->label('Annuler ma demande')
            ->icon('heroicon-m-arrow-uturn-left')
            ->color('danger')
            ->outlined()
            ->visible(fn (): bool => $this->connectionRequest->canBeCancelledBy(Auth::user()))
            ->requiresConfirmation()
            ->modalHeading('Annuler cette demande ?')
            ->action(function (): void {
                $this->authorize('cancel', $this->connectionRequest);

                if ($this->connectionRequest->cancel(Auth::user())) {
                    Notification::make()->title('Demande annulée.')->success()->send();
                }

                $this->connectionRequest->refresh();
            });
    }

    /** Une phrase : ce que la personne qui regarde doit faire maintenant. */
    private function nextStep(?Collaboration $agreement, bool $isAdminViewer): ?string
    {
        $user = Auth::user();
        $cr = $this->connectionRequest;

        if ($isAdminViewer) {
            return null;
        }

        if ($agreement) {
            return match ($agreement->status) {
                CollaborationStatus::EnCours => $agreement->isBuyer($user)
                    ? 'Vous êtes d\'accord. Réglez le paiement et la livraison avec le producteur sur WhatsApp, puis confirmez ici la réception.'
                    : 'Vous êtes d\'accord. Réglez le paiement et la livraison avec l\'acheteur sur WhatsApp. Il confirmera ici la réception.',
                CollaborationStatus::Terminee => 'Affaire terminée. Laissez un avis à l\'autre partie.',
                CollaborationStatus::Litige => 'Un litige est en cours : l\'équipe du Roi du Manioc revient vers vous.',
                CollaborationStatus::Annulee => 'Cet accord a été annulé.',
            };
        }

        $iSentLastProposal = $cr->latestProposal()?->sender_id === $user->id;

        return match ($cr->status) {
            ConnectionRequestStatus::EnAttente => $cr->canBeAcceptedBy($user)
                ? 'Une nouvelle demande. Acceptez-la pour discuter, ou refusez-la.'
                : 'Demande envoyée. Vous serez prévenu dès que l\'autre partie répond.',
            ConnectionRequestStatus::Acceptee, ConnectionRequestStatus::Negociation => 'Discutez, puis faites une proposition (quantité et prix) avec le bouton « Proposer » de la discussion.',
            ConnectionRequestStatus::Proposition => $iSentLastProposal
                ? 'Votre proposition est envoyée. En attente de réponse.'
                : 'Une proposition vous attend : acceptez-la ou refusez-la.',
            ConnectionRequestStatus::Refusee => 'Cette demande a été refusée.',
            ConnectionRequestStatus::Annulee => 'Cette demande a été annulée.',
            ConnectionRequestStatus::CollaborationConfirmee => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        $cr = $this->connectionRequest;
        $target = $cr->crop_offer_id ? $cr->cropOffer : $cr->buyerNeed;
        $agreement = $cr->collaboration;
        $stage = $cr->stage();
        $isViewerAdmin = $user->isAdmin() && ! $cr->isParty($user);

        // Résumé : l'accord s'il existe, sinon la dernière proposition, sinon les termes du
        // premier contact, sinon l'offre / le besoin d'origine.
        $terms = $cr->latestProposal()?->proposal_terms ?? $cr->initial_proposal_terms;

        return [
            'cr' => $cr,
            'steps' => ConnectionRequest::STAGES,
            'stageIndex' => $stage['index'],
            'terminal' => $stage['terminal'] ? ['label' => $stage['terminal'], 'date' => ($agreement ?? $cr)->updated_at->translatedFormat('d F Y')] : null,
            'agreement' => $agreement,
            'nextStep' => $this->nextStep($agreement, $isViewerAdmin),
            'whatsappUrl' => $agreement?->status === CollaborationStatus::EnCours ? $agreement->whatsappLinkFor($user) : null,
            'otherPartyLabel' => $cr->producerProfile->user_id === $user->id ? 'l\'acheteur' : 'le producteur',
            'isViewerAdmin' => $isViewerAdmin,
            'adminBackUrl' => ConnectionRequestResource::getUrl(panel: 'admin'),
            'summary' => [
                'product' => $agreement?->agreed_product ?? $cr->productLabel(),
                'quantity' => $agreement?->agreed_quantity ?? $terms['quantity'] ?? $target->quantity,
                'unit' => CropUnit::tryFrom($agreement?->agreed_unit ?? $terms['unit'] ?? $target->unit->value)?->label(),
                'priceTotal' => $agreement ? $agreement->agreed_price_total : ($terms['price_total'] ?? null),
                'zone' => $target->location,
                'producerName' => $cr->producerProfile->business_name,
                'buyerName' => $cr->buyerProfile->company_name ?: 'Acheteur',
            ],
        ];
    }
}
