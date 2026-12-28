<?php

namespace App\Filament\Espace\Pages;

use App\Enums\CropOrderStatus;
use App\Enums\CropUnit;
use App\Filament\Espace\Support\EspacePage;
use App\Filament\Resources\CropOrders\CropOrderResource;
use App\Models\CropOrder;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

/**
 * Commande producteur (`/mon-espace/commandes-produits/{cropOrder}`) : le producteur
 * accepte puis chiffre (prix + livraison, visible tout de suite de l'acheteur), l'acheteur
 * accepte ou refuse le prix, puis ils organisent la livraison entre eux (lien WhatsApp) ;
 * l'acheteur marque la commande reçue. Paiement pair-à-pair à côté, sans bloquer le
 * parcours. L'admin n'intervient qu'en cas de litige. Transitions derrière `CropOrderPolicy`.
 */
class CropOrderDetail extends EspacePage
{
    public const PAYMENT_DISCLAIMER = 'Cette déclaration ne constitue pas une preuve bancaire automatique : c\'est au producteur de vérifier la réception réelle des fonds avant de confirmer.';

    use AuthorizesRequests;

    protected static ?string $slug = 'commandes-produits/{cropOrder}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.espace.pages.crop-order-detail';

    public CropOrder $cropOrder;

    public function mount(CropOrder $cropOrder): void
    {
        $this->authorize('view', $cropOrder);

        $this->cropOrder = $cropOrder;
    }

    public function getTitle(): string|Htmlable
    {
        return $this->cropOrder->product_name;
    }

    public function getSubheading(): ?string
    {
        $o = $this->cropOrder;

        return 'Producteur : '.$o->producerProfile->business_name.' · Acheteur : '.($o->buyerProfile->company_name ?: 'Acheteur');
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [Orders::getUrl() => 'Mes commandes', $this->cropOrder->product_name];
    }

    /** Action simple (sans formulaire) déléguée à une transition du modèle. */
    private function modelTransitionAction(string $name, string $label, string $ability, string $success, string $color = 'primary', ?string $confirm = null, ?string $icon = null): Action
    {
        $predicate = 'can'.ucfirst(match ($ability) {
            'accept' => 'beAcceptedBy',
            'cancel' => 'beCancelledBy',
            default => $ability.'By',
        });

        return Action::make($name)
            ->label($label)
            ->color($color)
            ->icon($icon)
            ->visible(fn (): bool => $this->cropOrder->{$predicate}(Auth::user()))
            ->requiresConfirmation($confirm !== null)
            ->modalHeading($confirm)
            ->action(function () use ($ability, $success): void {
                $this->authorize($ability, $this->cropOrder);

                if ($this->cropOrder->{$ability}(Auth::user())) {
                    Notification::make()->title($success)->success()->send();
                }

                $this->cropOrder->refresh();
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->acceptAction(),
            $this->refuseAction(),
            $this->cancelAction(),
            $this->markDisputedAction(),
        ];
    }

    public function acceptAction(): Action
    {
        return $this->modelTransitionAction('accept', 'Accepter la commande', 'accept', 'Commande acceptée — envoyez maintenant votre prix.', icon: 'heroicon-m-check');
    }

    public function cancelAction(): Action
    {
        return $this->modelTransitionAction('cancel', 'Annuler la commande', 'cancel', 'Commande annulée.', 'danger', 'Annuler cette commande ?', 'heroicon-m-x-mark')
            ->outlined();
    }

    public function refuseAction(): Action
    {
        return Action::make('refuse')
            ->label('Refuser')
            ->icon('heroicon-m-x-mark')
            ->color('danger')
            ->outlined()
            ->visible(fn (): bool => $this->cropOrder->canBeRefusedBy(Auth::user()))
            ->modalHeading('Refuser cette commande ?')
            ->schema([
                Textarea::make('reason')->label('Motif du refus (facultatif)')->rows(2)->maxLength(500),
            ])
            ->modalSubmitActionLabel('Refuser la commande')
            ->action(function (array $data): void {
                $this->authorize('refuse', $this->cropOrder);

                if ($this->cropOrder->refuse(Auth::user(), filled($data['reason'] ?? null) ? $data['reason'] : null)) {
                    Notification::make()->title('Commande refusée.')->success()->send();
                }

                $this->cropOrder->refresh();
            });
    }

    public function markDisputedAction(): Action
    {
        return Action::make('markDisputed')
            ->label('Signaler un litige')
            ->icon('heroicon-m-flag')
            ->color('danger')
            ->visible(fn (): bool => Auth::user()->isAdmin() && ! $this->cropOrder->isParty(Auth::user()) && $this->cropOrder->canBeDisputedBy(Auth::user()))
            ->modalHeading('Signaler un litige')
            ->schema([
                Textarea::make('reason')->label('Motif du litige')->required()->maxLength(500)->rows(3),
            ])
            ->action(function (array $data): void {
                $this->authorize('markDisputed', $this->cropOrder);

                if ($this->cropOrder->markDisputed(Auth::user(), $data['reason'])) {
                    Notification::make()->title('Litige signalé.')->success()->send();
                }

                $this->cropOrder->refresh();
            });
    }

    public function submitPriceProposalAction(): Action
    {
        return Action::make('submitPriceProposal')
            ->label('Envoyer mon prix')
            ->icon('heroicon-m-currency-dollar')
            ->visible(fn (): bool => $this->cropOrder->canSubmitPriceProposalBy(Auth::user()))
            ->modalHeading('Votre prix pour cette commande')
            ->modalDescription('L\'acheteur le voit immédiatement et peut l\'accepter ou le refuser.')
            ->modalSubmitActionLabel('Envoyer à l\'acheteur')
            ->schema([
                Grid::make(['default' => 1, 'sm' => 2])->schema([
                    TextInput::make('product_price_total')->label('Prix du produit')->integer()->minValue(1)->suffix('FCFA')->required(),
                    TextInput::make('delivery_fee')->label('Frais de livraison')->integer()->minValue(0)->default(0)->suffix('FCFA')->required(),
                ]),
                Textarea::make('note')->label('Précisions (facultatif)')->rows(2)->maxLength(1000),
            ])
            ->action(function (array $data): void {
                $this->authorize('submitPriceProposal', $this->cropOrder);

                if ($this->cropOrder->submitPriceProposal(
                    Auth::user(),
                    (int) $data['product_price_total'],
                    (int) $data['delivery_fee'],
                    filled($data['note'] ?? null) ? $data['note'] : null,
                )) {
                    Notification::make()->title('Prix envoyé à l\'acheteur.')->success()->send();
                }

                $this->cropOrder->refresh();
            });
    }

    public function acceptPriceProposalAction(): Action
    {
        return $this->modelTransitionAction('acceptPriceProposal', 'Accepter ce prix', 'acceptPriceProposal', 'Commande confirmée !', 'success', 'Accepter ce prix et confirmer la commande ?', 'heroicon-m-check');
    }

    public function refusePriceProposalAction(): Action
    {
        return $this->modelTransitionAction('refusePriceProposal', 'Refuser ce prix', 'refusePriceProposal', 'Prix refusé — le producteur peut en proposer un nouveau.', 'danger', 'Refuser ce prix ? Le producteur pourra en proposer un nouveau.', 'heroicon-m-x-mark')
            ->outlined();
    }

    public function markDeliveredAction(): Action
    {
        return $this->modelTransitionAction('markDelivered', 'J\'ai reçu ma commande', 'markDelivered', 'Commande marquée comme livrée !', 'success', 'Confirmez-vous avoir bien reçu votre commande ?', 'heroicon-m-check-circle');
    }

    public function declarePaymentAction(): Action
    {
        return Action::make('declarePayment')
            ->label('Déclarer un paiement')
            ->icon('heroicon-m-banknotes')
            ->visible(fn (): bool => $this->cropOrder->canDeclarePaymentBy(Auth::user()))
            ->modalHeading('Déclarer un paiement')
            ->modalDescription(self::PAYMENT_DISCLAIMER)
            ->modalSubmitActionLabel('Déclarer le paiement')
            ->fillForm(fn (): array => ['amount' => $this->cropOrder->amountRemaining()])
            ->schema([
                TextInput::make('amount')->label('Montant payé')->integer()->minValue(1)->suffix('FCFA')->required(),
                TextInput::make('method')->label('Moyen de paiement')->placeholder('Ex. Mobile Money, espèces, virement')->required()->maxLength(60),
                Textarea::make('note')->label('Précisions (facultatif)')->placeholder('Référence de transaction, contexte…')->rows(2)->maxLength(500),
            ])
            ->action(function (array $data): void {
                $this->authorize('declarePayment', $this->cropOrder);

                if ($this->cropOrder->declarePayment(Auth::user(), (int) $data['amount'], $data['method'], filled($data['note'] ?? null) ? $data['note'] : null)) {
                    Notification::make()->title('Paiement déclaré.')->success()->send();
                }

                $this->cropOrder->refresh();
            });
    }

    public function confirmPaymentAction(): Action
    {
        return $this->modelTransitionAction('confirmPayment', 'J\'ai vérifié, confirmer', 'confirmPayment', 'Paiement confirmé.', 'success', 'Confirmez-vous avoir bien reçu ce paiement ?', 'heroicon-m-check-badge')
            ->visible(fn (): bool => $this->cropOrder->canRespondToPaymentBy(Auth::user()))
            ->modalDescription('⚠️ '.self::PAYMENT_DISCLAIMER);
    }

    public function contestPaymentAction(): Action
    {
        return Action::make('contestPayment')
            ->label('Contester')
            ->icon('heroicon-m-exclamation-triangle')
            ->color('danger')
            ->outlined()
            ->visible(fn (): bool => $this->cropOrder->canRespondToPaymentBy(Auth::user()))
            ->modalHeading('Contester cette déclaration')
            ->modalDescription('L\'acheteur pourra déclarer à nouveau son paiement.')
            ->schema([
                Textarea::make('reason')->label('Pourquoi contestez-vous cette déclaration ?')->required()->maxLength(500)->rows(3),
            ])
            ->action(function (array $data): void {
                $this->authorize('contestPayment', $this->cropOrder);

                if ($this->cropOrder->contestPayment(Auth::user(), $data['reason'])) {
                    Notification::make()->title('Paiement contesté — l\'acheteur peut redéclarer.')->success()->send();
                }

                $this->cropOrder->refresh();
            });
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        $o = $this->cropOrder;
        $happyPath = CropOrderStatus::happyPath();
        $isTerminalNegative = in_array($o->status, [CropOrderStatus::Refusee, CropOrderStatus::Annulee], true);

        return [
            'o' => $o,
            'steps' => $happyPath,
            'furthestIndex' => $o->furthestHappyPathIndex(),
            'currentIndex' => in_array($o->status, $happyPath, true) ? array_search($o->status, $happyPath, true) : null,
            'terminal' => $isTerminalNegative ? ['label' => $o->status->label(), 'date' => $o->updated_at->translatedFormat('d F Y à H\hi')] : null,
            'isTerminalNegative' => $isTerminalNegative,
            'activities' => $o->activities()->latest()->get(),
            'unitLabel' => CropUnit::tryFrom((string) $o->requested_unit)?->label() ?? $o->requested_unit,
            'whatsappLink' => $o->isParty($user) ? $o->whatsappLinkFor($user) : null,
            'isBuyer' => $o->isBuyer($user),
            'payments' => $o->payments()->latest('id')->get(),
            'amountPaid' => $o->amountPaid(),
            'amountRemaining' => $o->amountRemaining(),
            'isViewerAdmin' => $user->isAdmin() && ! $o->isParty($user),
            'adminBackUrl' => CropOrderResource::getUrl(panel: 'admin'),
            'money' => fn ($n) => number_format((float) $n, 0, ',', ' ').' FCFA',
        ];
    }
}
