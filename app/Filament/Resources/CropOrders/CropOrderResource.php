<?php

namespace App\Filament\Resources\CropOrders;

use App\Enums\CropOrderStatus;
use App\Filament\Espace\Pages\CropOrderDetail;
use App\Filament\Resources\CropOrders\Pages\ListCropOrders;
use App\Filament\Support\DisputeActions;
use App\Models\CropOrder;
use App\Support\Money;
use App\Support\Quantity;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Commandes producteur↔acheteur (§7) — l'admin n'intervient JAMAIS dans le déroulement
 * normal : lecture seule + résolution des litiges, seule mutation possible.
 */
class CropOrderResource extends Resource
{
    protected static ?string $model = CropOrder::class;

    protected static ?string $slug = 'commandes-produits';

    protected static ?string $modelLabel = 'commande produit';

    protected static ?string $pluralModelLabel = 'commandes produits';

    protected static ?string $navigationLabel = 'Commandes produits';

    protected static string|UnitEnum|null $navigationGroup = 'Mise en relation';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 7;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = CropOrder::where('status', CropOrderStatus::Litige)->count();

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
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['producerProfile', 'buyerProfile']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('product_name')->label('Produit')->searchable()->weight('bold')
                    ->description(fn (CropOrder $record): string => Quantity::format($record->requested_quantity, $record->requested_unit)),
                TextColumn::make('producerProfile.business_name')->label('Producteur')->searchable()->placeholder('—'),
                TextColumn::make('buyerProfile.company_name')->label('Acheteur')->searchable()->placeholder('—'),
                TextColumn::make('total_amount')->label('Montant convenu')->formatStateUsing(fn ($state) => $state ? Money::fcfa($state) : '—')->sortable(),
                TextColumn::make('delivery_location')->label('Livraison à')->toggleable(),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('created_at')->label('Passée le')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->recordActions([
                DisputeActions::resolve('Litige résolu — la commande reprend son cours.'),
                Action::make('open')->label('Ouvrir')->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(fn (CropOrder $record): string => CropOrderDetail::getUrl(['cropOrder' => $record])),
            ])
            ->emptyStateHeading('Aucune commande produit')
            ->emptyStateIcon('heroicon-o-truck');
    }

    public static function getPages(): array
    {
        return ['index' => ListCropOrders::route('/')];
    }
}
