<?php

namespace App\Filament\Espace\Pages;

use App\Actions\AcceptConnectionRequest;
use App\Enums\ConnectionRequestStatus;
use App\Enums\CropUnit;
use App\Filament\Espace\Support\EspacePage;
use App\Filament\Resources\ConnectionRequests\ConnectionRequestResource;
use App\Models\Collaboration;
use App\Models\ConnectionRequest;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;

/**
 * Une demande de mise en relation (`/mon-espace/demandes/{connectionRequest}`) — « le cœur
 * de la V1 » : discussion en plein cadre (propositions comprises) + étapes, résumé et
 * historique. Écran partagé : un admin peut l'ouvrir en lecture seule (supervision), jamais
 * agir à la place d'une partie (`Gate::before` exclut ces abilities). Les transitions sont
 * celles du modèle, derrière `ConnectionRequestPolicy`.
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
            $this->refuseAction(),
            $this->cancelAction(),
        ];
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
                            ? 'Demande acceptée — collaboration confirmée !'
                            : 'Demande acceptée — vous pouvez négocier.')
                        ->success()
                        ->send();
                }

                $this->connectionRequest->refresh();
            });
    }

    public function confirmCollaborationAction(): Action
    {
        return Action::make('confirmCollaboration')
            ->label('Confirmer la collaboration')
            ->icon('heroicon-m-hand-thumb-up')
            ->color('success')
            ->visible(fn (): bool => $this->connectionRequest->canConfirmCollaborationBy(Auth::user()))
            ->requiresConfirmation()
            ->modalHeading('Confirmer la collaboration ?')
            ->modalDescription('Les termes de la dernière proposition deviennent l\'accord entre vous.')
            ->action(function (): void {
                $this->authorize('confirmCollaboration', $this->connectionRequest);

                if ($this->connectionRequest->confirmCollaboration(Auth::user())) {
                    Notification::make()->title('Collaboration confirmée !')->success()->send();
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

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        $cr = $this->connectionRequest;
        $target = $cr->crop_offer_id ? $cr->cropOffer : $cr->buyerNeed;
        $happyPath = ConnectionRequestStatus::happyPath();
        $isTerminalNegative = in_array($cr->status, [ConnectionRequestStatus::Refusee, ConnectionRequestStatus::Annulee], true);

        // Résumé : la dernière vraie proposition prime, sinon les termes indiqués au premier
        // contact, sinon l'offre / le besoin d'origine.
        $terms = $cr->latestProposal()?->proposal_terms ?? $cr->initial_proposal_terms;

        return [
            'cr' => $cr,
            'steps' => $happyPath,
            'furthestIndex' => $cr->furthestHappyPathIndex(),
            'currentIndex' => in_array($cr->status, $happyPath, true) ? array_search($cr->status, $happyPath, true) : null,
            'terminal' => $isTerminalNegative ? ['label' => $cr->status->label(), 'date' => $cr->updated_at->translatedFormat('d F Y à H\hi')] : null,
            'isTerminalNegative' => $isTerminalNegative,
            'activities' => $cr->activities()->latest()->get(),
            'collaboration' => Collaboration::where('connection_request_id', $cr->id)->first(),
            'isViewerAdmin' => $user->isAdmin() && ! $cr->isParty($user),
            'adminBackUrl' => ConnectionRequestResource::getUrl(panel: 'admin'),
            'summary' => [
                'product' => $cr->productLabel(),
                'quantity' => $terms['quantity'] ?? $target->quantity,
                'unit' => CropUnit::tryFrom($terms['unit'] ?? $target->unit->value)?->label(),
                'priceTotal' => $terms['price_total'] ?? null,
                'zone' => $target->location,
                'producerName' => $cr->producerProfile->business_name,
                'buyerName' => $cr->buyerProfile->company_name ?: 'Acheteur',
            ],
        ];
    }
}
