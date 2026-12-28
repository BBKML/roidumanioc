<?php

namespace App\Filament\Resources\MarketplaceListings;

use App\Enums\ListingStatus;
use App\Filament\Resources\MarketplaceListings\Pages\ListMarketplaceListings;
use App\Models\MarketplaceListing;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Modération des annonces de l'ancien panneau `/marketplace` (MarketplaceListing) : une
 * annonce n'est visible qu'une fois validée. Distinct du catalogue B2B (CropOffer), publié
 * directement par les producteurs (cf. CLAUDE.md).
 */
class MarketplaceListingResource extends Resource
{
    protected static ?string $model = MarketplaceListing::class;

    protected static ?string $slug = 'annonces';

    protected static ?string $modelLabel = 'annonce';

    protected static ?string $pluralModelLabel = 'annonces marketplace';

    protected static ?string $navigationLabel = 'Annonces marketplace';

    protected static string|UnitEnum|null $navigationGroup = 'Boutique & marketplace';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = MarketplaceListing::where('status', ListingStatus::EnAttente)->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Annonces en attente de validation';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('seller'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('image')->label('')
                    ->state(fn (MarketplaceListing $record): ?string => $record->image_path ? asset($record->image_path) : null)
                    ->imageWidth(64)->imageHeight(44)->extraImgAttributes(['style' => 'object-fit:cover;border-radius:.5rem']),
                TextColumn::make('title')->label('Annonce')->searchable()->weight('bold')->wrap()
                    ->description(fn (MarketplaceListing $record): string => $record->type.' · '.$record->location),
                TextColumn::make('price_label')->label('Prix'),
                TextColumn::make('seller_name')->label('Vendeur')->searchable()
                    ->description(fn (MarketplaceListing $record): ?string => $record->is_official ? 'Boutique officielle' : $record->seller?->name),
                TextColumn::make('created_at')->label('Publiée le')->date('d/m/Y')->sortable(),
                TextColumn::make('status')->label('Statut')->badge(),
            ])
            ->filters([TrashedFilter::make()->label('Corbeille')])
            ->recordActions([
                Action::make('approve')->label('Publier')->icon('heroicon-m-check')->color('success')
                    ->visible(fn (MarketplaceListing $record): bool => $record->status !== ListingStatus::Validee && ! $record->trashed())
                    ->action(function (MarketplaceListing $record): void {
                        $record->update(['status' => ListingStatus::Validee]);
                        Notification::make()->success()->title('Annonce publiée')->send();
                    }),
                ActionGroup::make([
                    Action::make('reject')->label('Refuser')->icon('heroicon-m-x-mark')->color('danger')
                        ->visible(fn (MarketplaceListing $record): bool => $record->status === ListingStatus::EnAttente)
                        ->requiresConfirmation()->modalHeading('Refuser cette annonce ?')
                        ->action(function (MarketplaceListing $record): void {
                            $record->update(['status' => ListingStatus::Refuse]);
                            Notification::make()->success()->title('Annonce refusée')->send();
                        }),
                    Action::make('unpublish')->label('Retirer du site')->icon('heroicon-m-eye-slash')
                        ->visible(fn (MarketplaceListing $record): bool => $record->status === ListingStatus::Validee)
                        ->requiresConfirmation()->modalDescription('L\'annonce repasse en attente de validation.')
                        ->action(function (MarketplaceListing $record): void {
                            $record->update(['status' => ListingStatus::EnAttente]);
                            Notification::make()->success()->title('Annonce retirée — repassée en attente')->send();
                        }),
                    DeleteAction::make()->label('Supprimer'),
                    RestoreAction::make()->label('Restaurer'),
                ]),
            ])
            ->emptyStateHeading('Aucune annonce')
            ->emptyStateIcon('heroicon-o-megaphone');
    }

    public static function getPages(): array
    {
        return ['index' => ListMarketplaceListings::route('/')];
    }
}
