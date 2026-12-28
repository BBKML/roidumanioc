<?php

namespace App\Filament\Resources\ConnectionRequests;

use App\Filament\Espace\Pages\ConnectionRequestDetail;
use App\Filament\Resources\ConnectionRequests\Pages\ListConnectionRequests;
use App\Models\ConnectionRequest;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Demandes de mise en relation — supervision PASSIVE (aucune mutation). Le détail est l'écran
 * partagé `learner.requests.show`, ouvert à l'admin en lecture seule (bandeau dédié).
 */
class ConnectionRequestResource extends Resource
{
    protected static ?string $model = ConnectionRequest::class;

    protected static ?string $slug = 'demandes';

    protected static ?string $modelLabel = 'demande';

    protected static ?string $pluralModelLabel = 'demandes de mise en relation';

    protected static ?string $navigationLabel = 'Demandes';

    protected static string|UnitEnum|null $navigationGroup = 'Mise en relation';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 5;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['producerProfile', 'buyerProfile', 'cropOffer', 'buyerNeed']))
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (ConnectionRequest $record): string => ConnectionRequestDetail::getUrl(['connectionRequest' => $record]))
            ->columns([
                TextColumn::make('product')->label('Produit')->weight('bold')
                    ->state(fn (ConnectionRequest $record): string => $record->productLabel())
                    ->description(fn (ConnectionRequest $record): string => $record->crop_offer_id ? 'Sur une offre' : 'Sur un besoin'),
                TextColumn::make('producerProfile.business_name')->label('Producteur')->searchable()->placeholder('—'),
                TextColumn::make('buyerProfile.company_name')->label('Acheteur')->searchable()->placeholder('—'),
                TextColumn::make('requester_role')->label('Initiée par')
                    ->formatStateUsing(fn (?string $state): string => $state === 'acheteur' ? 'Acheteur' : 'Producteur'),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('created_at')->label('Créée le')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->recordActions([
                Action::make('open')->label('Ouvrir')->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(fn (ConnectionRequest $record): string => ConnectionRequestDetail::getUrl(['connectionRequest' => $record])),
            ])
            ->emptyStateHeading('Aucune demande')
            ->emptyStateIcon('heroicon-o-arrows-right-left');
    }

    public static function getPages(): array
    {
        return ['index' => ListConnectionRequests::route('/')];
    }
}
