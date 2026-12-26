<?php

namespace App\Filament\Espace\Concerns;

use App\Actions\CreateConnectionRequest;
use App\Filament\Espace\Pages\ConnectionRequestDetail;
use App\Models\BuyerNeed;
use App\Models\CropOffer;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Amorce d'une mise en relation (acheteur → offre, producteur → besoin) : quantité et
 * prix facultatifs, pré-remplis depuis l'offre ou le besoin, + message facultatif. Toute
 * la règle métier (compte suspendu, rate limit, pas deux demandes ouvertes entre les
 * mêmes parties, premier message posté dans le fil) reste dans `CreateConnectionRequest`.
 */
trait StartsConnectionRequest
{
    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** Rôle de celui qui contacte : 'acheteur' (offre) ou 'producteur' (besoin). */
    abstract protected function requesterRole(): string;

    abstract protected function target(): CropOffer|BuyerNeed;

    abstract protected function sentNotificationTitle(): string;

    abstract protected function unitLabel(): string;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Text::make('Pré-rempli avec les valeurs annoncées — ajustez si vous négociez, ou videz ces champs pour simplement discuter d\'abord.'),
                Grid::make(['default' => 1, 'sm' => 2])->schema([
                    TextInput::make('quantity')
                        ->label('Quantité souhaitée ('.$this->unitLabel().')')
                        ->numeric()
                        ->minValue(0.01)
                        ->maxValue(99999999.99)
                        ->requiredWith('price_total'),
                    TextInput::make('price_total')
                        ->label('Prix proposé (facultatif)')
                        ->integer()
                        ->minValue(1)
                        ->suffix('FCFA'),
                ]),
                Textarea::make('message')
                    ->label('Votre message (facultatif)')
                    ->placeholder('Précisez votre demande…')
                    ->helperText('Vos coordonnées personnelles ne sont jamais partagées automatiquement.')
                    ->rows(4)
                    ->maxLength(1000),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        try {
            $connectionRequest = app(CreateConnectionRequest::class)->handle(
                Auth::user(),
                $this->requesterRole(),
                $this->target(),
                filled($data['message'] ?? null) ? $data['message'] : null,
                filled($data['quantity'] ?? null) ? (float) $data['quantity'] : null,
                filled($data['price_total'] ?? null) ? (int) $data['price_total'] : null,
            );
        } catch (ValidationException $e) {
            // Erreur générale (doublon, rate limit) : une notification, jamais rattachée au
            // champ message, qui n'y est pour rien.
            Notification::make()->title($e->validator->errors()->first())->danger()->send();

            return;
        }

        Notification::make()->title($this->sentNotificationTitle())->success()->send();

        $this->redirect(ConnectionRequestDetail::getUrl(['connectionRequest' => $connectionRequest]));
    }
}
