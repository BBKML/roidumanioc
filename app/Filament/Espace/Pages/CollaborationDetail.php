<?php

namespace App\Filament\Espace\Pages;

use App\Enums\CollaborationDeliveryStatus;
use App\Enums\CollaborationStatus;
use App\Enums\CropUnit;
use App\Filament\Espace\Support\EspacePage;
use App\Filament\Resources\Collaborations\CollaborationResource;
use App\Models\Collaboration;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

/**
 * « Ma collaboration » (`/mon-espace/collaborations/{collaboration}`) : accord, paiement
 * pair-à-pair (l'acheteur déclare, le producteur confirme — Le Roi du Manioc ne touche pas
 * l'argent) et livraison. Un admin l'ouvre en lecture seule ; son seul pouvoir ici est de
 * signaler un litige. Transitions du modèle derrière `CollaborationPolicy`.
 */
class CollaborationDetail extends EspacePage
{
    use AuthorizesRequests;

    /** Avertissement légal du §19, affiché à la déclaration ET à la confirmation. */
    public const PAYMENT_DISCLAIMER = 'Cette déclaration ne constitue pas une preuve bancaire automatique : c\'est au producteur de vérifier la réception réelle des fonds avant de confirmer.';

    protected static ?string $slug = 'collaborations/{collaboration}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.espace.pages.collaboration-detail';

    public Collaboration $collaboration;

    public function mount(Collaboration $collaboration): void
    {
        $this->authorize('view', $collaboration);

        $this->collaboration = $collaboration;
    }

    public function getTitle(): string|Htmlable
    {
        return $this->collaboration->agreed_product;
    }

    public function getSubheading(): ?string
    {
        $c = $this->collaboration;

        return 'Producteur : '.$c->producerProfile->business_name.' · Acheteur : '.($c->buyerProfile->company_name ?: 'Acheteur');
    }

    private function refreshCollaboration(): void
    {
        $this->collaboration->refresh();
    }

    public function cancelAction(): Action
    {
        return Action::make('cancel')
            ->label('Annuler la collaboration')
            ->icon('heroicon-m-x-mark')
            ->color('danger')
            ->outlined()
            ->visible(fn (): bool => $this->collaboration->canBeCancelledBy(Auth::user()))
            ->requiresConfirmation()
            ->modalHeading('Annuler cette collaboration ?')
            ->action(function (): void {
                $this->authorize('cancel', $this->collaboration);

                if ($this->collaboration->cancel(Auth::user())) {
                    Notification::make()->title('Collaboration annulée.')->success()->send();
                }

                $this->refreshCollaboration();
            });
    }

    public function markDisputedAction(): Action
    {
        return Action::make('markDisputed')
            ->label('Signaler un litige')
            ->icon('heroicon-m-flag')
            ->color('danger')
            ->visible(fn (): bool => Auth::user()->isAdmin() && ! $this->collaboration->isParty(Auth::user()) && $this->collaboration->canBeDisputedBy(Auth::user()))
            ->modalHeading('Signaler un litige')
            ->schema([
                Textarea::make('reason')->label('Motif du litige')->required()->maxLength(500)->rows(3),
            ])
            ->action(function (array $data): void {
                $this->authorize('markDisputed', $this->collaboration);

                if ($this->collaboration->markDisputed(Auth::user(), $data['reason'])) {
                    Notification::make()->title('Litige signalé.')->success()->send();
                }

                $this->refreshCollaboration();
            });
    }

    public function declarePaymentAction(): Action
    {
        return Action::make('declarePayment')
            ->label('Déclarer un paiement')
            ->icon('heroicon-m-banknotes')
            ->visible(fn (): bool => $this->collaboration->canDeclarePaymentBy(Auth::user()))
            ->modalHeading('Déclarer un paiement')
            ->modalDescription(self::PAYMENT_DISCLAIMER)
            ->modalSubmitActionLabel('Déclarer le paiement')
            ->fillForm(fn (): array => ['amount' => $this->collaboration->agreed_price_total])
            ->schema([
                TextInput::make('amount')->label('Montant payé')->integer()->minValue(1)->suffix('FCFA')->required(),
                TextInput::make('method')->label('Moyen de paiement')->placeholder('Ex. Mobile Money, espèces, virement')->required()->maxLength(60),
                Textarea::make('note')->label('Précisions (facultatif)')->placeholder('Référence de transaction, contexte…')->rows(2)->maxLength(500),
            ])
            ->action(function (array $data): void {
                $this->authorize('declarePayment', $this->collaboration);

                if ($this->collaboration->declarePayment(Auth::user(), (int) $data['amount'], $data['method'], filled($data['note'] ?? null) ? $data['note'] : null)) {
                    Notification::make()->title('Paiement déclaré.')->success()->send();
                }

                $this->refreshCollaboration();
            });
    }

    public function confirmPaymentAction(): Action
    {
        return Action::make('confirmPayment')
            ->label('J\'ai vérifié, confirmer')
            ->icon('heroicon-m-check-badge')
            ->color('success')
            ->visible(fn (): bool => $this->collaboration->canRespondToPaymentBy(Auth::user()))
            ->requiresConfirmation()
            ->modalHeading('Confirmez-vous avoir bien reçu ce paiement ?')
            ->modalDescription('⚠️ '.self::PAYMENT_DISCLAIMER)
            ->action(function (): void {
                $this->authorize('confirmPayment', $this->collaboration);

                if ($this->collaboration->confirmPayment(Auth::user())) {
                    Notification::make()->title('Paiement confirmé.')->success()->send();
                }

                $this->refreshCollaboration();
            });
    }

    public function contestPaymentAction(): Action
    {
        return Action::make('contestPayment')
            ->label('Contester')
            ->icon('heroicon-m-exclamation-triangle')
            ->color('danger')
            ->outlined()
            ->visible(fn (): bool => $this->collaboration->canRespondToPaymentBy(Auth::user()))
            ->modalHeading('Contester cette déclaration')
            ->modalDescription('L\'acheteur pourra déclarer à nouveau son paiement.')
            ->schema([
                Textarea::make('reason')->label('Pourquoi contestez-vous cette déclaration ?')->required()->maxLength(500)->rows(3),
            ])
            ->action(function (array $data): void {
                $this->authorize('contestPayment', $this->collaboration);

                if ($this->collaboration->contestPayment(Auth::user(), $data['reason'])) {
                    Notification::make()->title('Paiement contesté — l\'acheteur peut redéclarer.')->success()->send();
                }

                $this->refreshCollaboration();
            });
    }

    private function deliveryAction(string $name, CollaborationDeliveryStatus $to, string $label, bool $confirm = false): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($to === CollaborationDeliveryStatus::Receptionnee ? 'heroicon-m-check-circle' : 'heroicon-m-truck')
            ->visible(fn (): bool => $this->collaboration->canMarkDeliveryStepBy(Auth::user(), $to))
            ->requiresConfirmation($confirm)
            ->modalHeading($confirm ? 'Confirmez-vous avoir bien reçu la marchandise ?' : null)
            ->action(function () use ($to): void {
                $this->authorize('markDeliveryStep', [$this->collaboration, $to]);

                if ($this->collaboration->markDeliveryStep(Auth::user(), $to)) {
                    Notification::make()->title('Étape de livraison mise à jour.')->success()->send();
                }

                $this->refreshCollaboration();
            });
    }

    public function markDeliveryInProgressAction(): Action
    {
        return $this->deliveryAction('markDeliveryInProgress', CollaborationDeliveryStatus::EnCours, 'Marquer « en cours »');
    }

    public function markDeliveryDoneAction(): Action
    {
        return $this->deliveryAction('markDeliveryDone', CollaborationDeliveryStatus::Effectuee, 'Marquer « effectuée »');
    }

    public function markDeliveryReceivedAction(): Action
    {
        return $this->deliveryAction('markDeliveryReceived', CollaborationDeliveryStatus::Receptionnee, 'J\'ai reçu, confirmer', confirm: true);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        $c = $this->collaboration;
        $happyPath = CollaborationStatus::happyPath();
        $currentIndex = in_array($c->status, $happyPath, true) ? array_search($c->status, $happyPath, true) : null;
        $deliverySteps = CollaborationDeliveryStatus::steps();
        $deliveryIndex = $c->delivery?->status ? array_search($c->delivery->status, $deliverySteps, true) : 0;

        return [
            'c' => $c,
            'steps' => $happyPath,
            'currentIndex' => $currentIndex,
            'deliverySteps' => $deliverySteps,
            'deliveryIndex' => $deliveryIndex === false ? 0 : $deliveryIndex,
            'payments' => $c->payments()->latest('id')->get(),
            'isViewerAdmin' => $user->isAdmin() && ! $c->isParty($user),
            'adminBackUrl' => CollaborationResource::getUrl(panel: 'admin'),
            'unitLabel' => CropUnit::tryFrom((string) $c->agreed_unit)?->label() ?? $c->agreed_unit,
            'connectionRequestUrl' => $c->connection_request_id ? ConnectionRequestDetail::getUrl(['connectionRequest' => $c->connection_request_id]) : null,
        ];
    }
}
