<?php

namespace App\Filament\Espace\Concerns;

use App\Enums\ConnectionRequestStatus;
use App\Filament\Espace\Pages\ConnectionRequestDetail;
use App\Models\ConnectionRequest;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Boîte de réception des demandes de mise en relation (producteur ou acheteur) : les
 * demandes reçues ET envoyées par ce profil, filtrables par statut. Le détail (fil de
 * discussion, étapes) s'ouvre sur `ConnectionRequestDetail`, gardé par
 * `ConnectionRequestPolicy`.
 */
trait ListsConnectionRequests
{
    /**
     * Relation `connectionRequests()` du profil (producteur ou acheteur) du membre — `null`
     * s'il n'en a pas (la page redirige alors vers l'activation, cf. Requires*Profile).
     */
    abstract protected function requestsRelation(): ?HasMany;

    /** Libellé de l'autre partie (« Acheteur » / « Producteur ») et son nom affiché. */
    abstract protected function otherPartyColumn(): TextColumn;

    public function table(Table $table): Table
    {
        $userId = auth()->id();

        return $table
            ->query(fn () => ($this->requestsRelation()?->getQuery() ?? ConnectionRequest::query()->whereRaw('1 = 0'))
                ->with(['cropOffer', 'buyerNeed', 'buyerProfile', 'producerProfile']))
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('product')
                    ->label('Objet')
                    ->state(fn (ConnectionRequest $record): string => $record->productLabel())
                    ->weight('medium'),
                $this->otherPartyColumn(),
                TextColumn::make('direction')
                    ->label('Sens')
                    ->state(fn (ConnectionRequest $record): string => $record->requester_user_id === $userId ? 'Envoyée' : 'Reçue')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Reçue' ? 'info' : 'gray'),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge(),
                TextColumn::make('updated_at')
                    ->label('Mise à jour')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options(ConnectionRequestStatus::class),
            ], layout: FiltersLayout::AboveContent)
            ->recordUrl(fn (ConnectionRequest $record): string => ConnectionRequestDetail::getUrl(['connectionRequest' => $record]))
            ->recordActions([
                Action::make('open')
                    ->label('Ouvrir')
                    ->icon('heroicon-m-arrow-right')
                    ->url(fn (ConnectionRequest $record): string => ConnectionRequestDetail::getUrl(['connectionRequest' => $record])),
            ])
            ->emptyStateIcon('heroicon-o-chat-bubble-left-right')
            ->emptyStateHeading('Aucune demande pour l\'instant')
            ->paginated([15, 30]);
    }
}
