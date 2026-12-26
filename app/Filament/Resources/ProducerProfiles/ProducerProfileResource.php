<?php

namespace App\Filament\Resources\ProducerProfiles;

use App\Enums\ActivityType;
use App\Filament\Resources\ProducerProfiles\Pages\ListProducerProfiles;
use App\Filament\Resources\ProducerProfiles\Pages\ViewProducerProfile;
use App\Filament\Resources\ProducerProfiles\RelationManagers\ConnectionRequestsRelationManager;
use App\Filament\Resources\ProducerProfiles\RelationManagers\CropOffersRelationManager;
use App\Models\ProducerProfile;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Producteurs : supervision + vérification d'identité (badge public « Producteur
 * vérifié »). Vérifier exige de cocher « j'ai vérifié l'identité » (même garde-fou que
 * l'ancien écran) ; ProducerProfile::verify()/rejectVerification() sont idempotents.
 */
class ProducerProfileResource extends Resource
{
    protected static ?string $model = ProducerProfile::class;

    protected static ?string $slug = 'producteurs';

    protected static ?string $modelLabel = 'producteur';

    protected static ?string $pluralModelLabel = 'producteurs';

    protected static ?string $navigationLabel = 'Producteurs';

    protected static string|UnitEnum|null $navigationGroup = 'Mise en relation';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'business_name';

    public static function getNavigationBadge(): ?string
    {
        $count = ProducerProfile::whereNull('verified_at')->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Producteurs à vérifier';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['business_name', 'zone', 'user.name'];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function verifyAction(): Action
    {
        return Action::make('verify')
            ->label('Vérifier')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (ProducerProfile $record): bool => ! $record->isVerified())
            ->modalHeading(fn (ProducerProfile $record): string => 'Vérifier '.$record->business_name)
            ->modalDescription('Le badge « Producteur vérifié » s\'affichera publiquement sur ses offres et son profil.')
            ->modalSubmitActionLabel('Vérifier le producteur')
            ->schema([
                Checkbox::make('identity_checked')
                    ->label("J'ai vérifié l'identité du producteur (pièce d'identité, RCCM ou visite)")
                    ->accepted()
                    ->validationMessages(['accepted' => 'Cochez la case une fois l\'identité réellement vérifiée.']),
            ])
            ->action(function (ProducerProfile $record): void {
                $record->verify(auth()->user())
                    ? Notification::make()->success()->title('Producteur vérifié')->send()
                    : Notification::make()->warning()->title('Ce producteur était déjà vérifié')->send();
            });
    }

    public static function revokeAction(): Action
    {
        return Action::make('revoke')
            ->label('Retirer la vérification')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (ProducerProfile $record): bool => $record->isVerified())
            ->requiresConfirmation()
            ->modalDescription('Le badge public disparaît immédiatement.')
            ->action(function (ProducerProfile $record): void {
                $record->rejectVerification()
                    ? Notification::make()->success()->title('Vérification retirée')->send()
                    : Notification::make()->warning()->title('Ce producteur n\'était pas vérifié')->send();
            });
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Profil')
                    ->icon('heroicon-o-building-storefront')
                    ->columnSpan(2)
                    ->columns(3)
                    ->schema([
                        TextEntry::make('business_name')->label('Exploitation')->weight('bold'),
                        TextEntry::make('activity_type')->label('Activité')->badge()->color('info'),
                        TextEntry::make('zone')->label('Zone'),
                        TextEntry::make('rccm_number')->label('N° RCCM')->placeholder('—')->copyable(),
                        TextEntry::make('years_active')->label('Années d\'activité')->placeholder('—'),
                        TextEntry::make('capacity_note')->label('Capacité')->placeholder('—'),
                        TextEntry::make('bio')->label('Présentation')->placeholder('—')->columnSpanFull(),
                    ]),
                Section::make('Vérification & réputation')
                    ->icon('heroicon-o-shield-check')
                    ->columnSpan(1)
                    ->schema([
                        ImageEntry::make('logo_path')->label('Logo')->disk('public')->imageHeight(72)->visible(fn (ProducerProfile $record) => filled($record->logo_path)),
                        TextEntry::make('verified_at')->label('Vérifié le')->dateTime('d/m/Y')->placeholder('Non vérifié')
                            ->badge()->color(fn (ProducerProfile $record) => $record->isVerified() ? 'success' : 'warning'),
                        TextEntry::make('verifier.name')->label('Vérifié par')->placeholder('—'),
                        TextEntry::make('rating')->label('Note moyenne')
                            ->state(fn (ProducerProfile $record): string => $record->averageRating()
                                ? number_format($record->averageRating(), 1, ',', ' ').' ★ ('.$record->reviewsCount().' avis)'
                                : 'Aucun avis'),
                        TextEntry::make('volume')->label('Commandes livrées')
                            ->state(fn (ProducerProfile $record): string => $record->completedOrdersCount().' commande(s)'),
                        TextEntry::make('user.name')->label('Compte')->helperText(fn (ProducerProfile $record) => $record->user?->phone ?: $record->user?->email),
                        TextEntry::make('terms_accepted_at')->label('Conditions acceptées le')->dateTime('d/m/Y H:i')->placeholder('—'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user')->withCount('cropOffers'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('logo_path')->label('')->disk('public')->circular()->imageSize(36)
                    ->defaultImageUrl(asset('img/logo.png')),
                TextColumn::make('business_name')->label('Producteur')->searchable()->sortable()->weight('bold')
                    ->description(fn (ProducerProfile $record): ?string => $record->user?->name),
                TextColumn::make('activity_type')->label('Activité')->badge()->color('info'),
                TextColumn::make('zone')->label('Zone')->searchable()->sortable(),
                TextColumn::make('crop_offers_count')->label('Offres')->sortable()->alignCenter(),
                TextColumn::make('verified_at')->label('Vérification')
                    ->state(fn (ProducerProfile $record): string => $record->isVerified() ? 'Vérifié' : 'À vérifier')
                    ->badge()
                    ->color(fn (ProducerProfile $record): string => $record->isVerified() ? 'success' : 'warning'),
                TextColumn::make('created_at')->label('Inscrit le')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('activity_type')->label('Activité')->options(ActivityType::class),
            ])
            ->recordActions([
                self::verifyAction(),
                ActionGroup::make([
                    ViewAction::make()->label('Fiche'),
                    Action::make('public')
                        ->label('Voir le profil public')
                        ->icon('heroicon-m-globe-alt')
                        ->url(fn (ProducerProfile $record): string => route('producers.show', $record), shouldOpenInNewTab: true),
                    self::revokeAction(),
                ]),
            ])
            ->emptyStateHeading('Aucun producteur dans cette vue')
            ->emptyStateIcon('heroicon-o-check-badge');
    }

    public static function getRelations(): array
    {
        return [
            CropOffersRelationManager::class,
            ConnectionRequestsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducerProfiles::route('/'),
            'view' => ViewProducerProfile::route('/{record}'),
        ];
    }
}
