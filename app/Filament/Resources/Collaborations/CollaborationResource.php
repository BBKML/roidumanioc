<?php

namespace App\Filament\Resources\Collaborations;

use App\Enums\CollaborationStatus;
use App\Filament\Espace\Pages\ConnectionRequestDetail;
use App\Filament\Resources\Collaborations\Pages\ListCollaborations;
use App\Filament\Support\DisputeActions;
use App\Models\Collaboration;
use App\Support\Money;
use App\Support\Quantity;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Accords conclus (table `collaborations`) : vue d'ensemble + résolution des litiges. Le
 * détail est la page de l'affaire dans « Mon espace » (lecture seule pour l'admin, c'est
 * aussi là qu'il signale un litige).
 */
class CollaborationResource extends Resource
{
    protected static ?string $model = Collaboration::class;

    protected static ?string $slug = 'collaborations';

    protected static ?string $modelLabel = 'accord';

    protected static ?string $pluralModelLabel = 'accords';

    protected static ?string $navigationLabel = 'Accords conclus';

    protected static string|UnitEnum|null $navigationGroup = 'Mise en relation';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandRaised;

    protected static ?int $navigationSort = 6;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Collaboration::where('status', CollaborationStatus::Litige)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Litiges à résoudre';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['producerProfile', 'buyerProfile', 'connectionRequest.cropOffer', 'connectionRequest.buyerNeed']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('agreed_product')->label('Produit')->searchable()->weight('bold')
                    ->description(fn (Collaboration $record): string => Quantity::format($record->agreed_quantity, $record->agreed_unit)),
                TextColumn::make('producerProfile.business_name')->label('Producteur')->searchable()->placeholder('—'),
                TextColumn::make('buyerProfile.company_name')->label('Acheteur')->searchable()->placeholder('—'),
                TextColumn::make('value')->label('Valeur')
                    ->state(fn (Collaboration $record): string => $record->estimatedValue() ? Money::fcfa($record->estimatedValue()) : '—')
                    ->description(fn (Collaboration $record): ?string => $record->agreed_price_total ? 'Prix négocié' : ($record->estimatedValue() ? 'Estimation' : null)),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('created_at')->label('Confirmée le')->date('d/m/Y')->sortable(),
            ])
            ->recordActions([
                DisputeActions::resolve("Litige résolu — l'accord repasse en cours."),
                ActionGroup::make([
                    Action::make('open')->label("Ouvrir l'affaire")->icon('heroicon-m-arrow-top-right-on-square')
                        ->url(fn (Collaboration $record): string => ConnectionRequestDetail::getUrl(['connectionRequest' => $record->connection_request_id])),
                ]),
            ])
            ->emptyStateHeading('Aucun accord')
            ->emptyStateIcon('heroicon-o-hand-raised');
    }

    public static function getPages(): array
    {
        return ['index' => ListCollaborations::route('/')];
    }
}
