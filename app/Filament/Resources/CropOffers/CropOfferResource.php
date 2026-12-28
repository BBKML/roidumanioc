<?php

namespace App\Filament\Resources\CropOffers;

use App\Enums\CropOfferStatus;
use App\Filament\Resources\CropOffers\Pages\ListCropOffers;
use App\Filament\Resources\ProducerProfiles\ProducerProfileResource;
use App\Models\CropOffer;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Offres producteur : publication directe par le producteur (pas de file de validation) —
 * le seul pouvoir admin est de retirer un contenu problématique (archiver) et de le
 * republier.
 */
class CropOfferResource extends Resource
{
    protected static ?string $model = CropOffer::class;

    protected static ?string $slug = 'offres';

    protected static ?string $modelLabel = 'offre';

    protected static ?string $pluralModelLabel = 'offres';

    protected static ?string $navigationLabel = 'Offres des producteurs';

    protected static string|UnitEnum|null $navigationGroup = 'Mise en relation';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'product_name';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('producerProfile'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('product_name')->label('Produit')->searchable()->sortable()->weight('bold')
                    ->description(fn (CropOffer $record): ?string => $record->variety),
                TextColumn::make('producerProfile.business_name')->label('Producteur')->searchable()
                    ->url(fn (CropOffer $record): ?string => $record->producerProfile ? ProducerProfileResource::getUrl('view', ['record' => $record->producerProfile]) : null),
                TextColumn::make('quantity')->label('Quantité')
                    ->formatStateUsing(fn ($state, CropOffer $record): string => rtrim(rtrim(number_format((float) $state, 2, ',', ' '), '0'), ',').' '.$record->unit?->label()),
                TextColumn::make('price_indicative')->label('Prix indicatif')->formatStateUsing(fn ($state) => $state ? Money::fcfa($state) : '—')->sortable(),
                TextColumn::make('location')->label('Lieu')->searchable()->toggleable(),
                IconColumn::make('is_available')->label('Dispo.')->boolean(),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('created_at')->label('Publiée le')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(CropOfferStatus::class),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('public')->label('Voir la fiche publique')->icon('heroicon-m-globe-alt')
                        ->url(fn (CropOffer $record): string => route('products.show', $record), shouldOpenInNewTab: true),
                    Action::make('archive')->label('Archiver (retirer du site)')->icon('heroicon-m-archive-box')->color('danger')
                        ->visible(fn (CropOffer $record): bool => $record->status !== CropOfferStatus::Archivee)
                        ->requiresConfirmation()
                        ->action(function (CropOffer $record): void {
                            $record->update(['status' => CropOfferStatus::Archivee]);
                            Notification::make()->success()->title('Offre archivée')->send();
                        }),
                    Action::make('restore')->label('Republier')->icon('heroicon-m-arrow-uturn-left')->color('success')
                        ->visible(fn (CropOffer $record): bool => $record->status === CropOfferStatus::Archivee)
                        ->requiresConfirmation()
                        ->action(function (CropOffer $record): void {
                            $record->update(['status' => CropOfferStatus::Publiee]);
                            Notification::make()->success()->title('Offre republiée')->send();
                        }),
                ]),
            ])
            ->emptyStateHeading('Aucune offre')
            ->emptyStateIcon('heroicon-o-cube');
    }

    public static function getPages(): array
    {
        return ['index' => ListCropOffers::route('/')];
    }
}
