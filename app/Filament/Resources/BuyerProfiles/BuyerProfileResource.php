<?php

namespace App\Filament\Resources\BuyerProfiles;

use App\Actions\Admin\ManageMember;
use App\Enums\BuyerType;
use App\Enums\UserStatus;
use App\Filament\Resources\BuyerProfiles\Pages\ListBuyerProfiles;
use App\Filament\Resources\Users\UserResource;
use App\Models\BuyerProfile;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Acheteurs : pas de vérification d'identité côté acheteur (aucun badge public) — seule
 * action propre : suspendre/réactiver le compte, via les mêmes gardes que les membres.
 */
class BuyerProfileResource extends Resource
{
    protected static ?string $model = BuyerProfile::class;

    protected static ?string $slug = 'acheteurs';

    protected static ?string $modelLabel = 'acheteur';

    protected static ?string $pluralModelLabel = 'acheteurs';

    protected static ?string $navigationLabel = 'Acheteurs';

    protected static string|UnitEnum|null $navigationGroup = 'Mise en relation';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'company_name';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user')->withCount('buyerNeeds'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('company_name')->label('Acheteur')->searchable()->sortable()->weight('bold')->placeholder('—')
                    ->description(fn (BuyerProfile $record): ?string => $record->user?->name),
                TextColumn::make('buyer_type')->label('Type')->badge()->color('info'),
                TextColumn::make('zone')->label('Zone')->searchable()->sortable(),
                TextColumn::make('buyer_needs_count')->label('Besoins')->sortable()->alignCenter(),
                TextColumn::make('user.phone')->label('Téléphone')->copyable()->placeholder('—')->toggleable(),
                TextColumn::make('user.status')->label('Compte')->badge(),
                TextColumn::make('created_at')->label('Activé le')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('buyer_type')->label('Type')->options(BuyerType::class),
                TernaryFilter::make('suspended')
                    ->label('Comptes suspendus')
                    ->queries(
                        true: fn (Builder $query) => $query->whereHas('user', fn ($q) => $q->where('status', UserStatus::Suspendu)),
                        false: fn (Builder $query) => $query->whereHas('user', fn ($q) => $q->where('status', UserStatus::Actif)),
                    ),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('member')->label('Fiche membre')->icon('heroicon-m-user')
                        ->url(fn (BuyerProfile $record): string => UserResource::getUrl('view', ['record' => $record->user_id])),
                    Action::make('toggleSuspend')
                        ->label(fn (BuyerProfile $record): string => $record->user?->isActive() ? 'Suspendre le compte' : 'Réactiver le compte')
                        ->icon('heroicon-m-no-symbol')
                        ->color(fn (BuyerProfile $record): string => $record->user?->isActive() ? 'danger' : 'success')
                        ->visible(fn (BuyerProfile $record): bool => $record->user_id !== auth()->id())
                        ->requiresConfirmation()
                        ->action(function (BuyerProfile $record): void {
                            $result = ManageMember::toggleSuspend($record->user_id, auth()->user());
                            $n = Notification::make()->title($result['message']);
                            ($result['ok'] ? $n->success() : $n->danger())->send();
                        }),
                ]),
            ])
            ->emptyStateHeading('Aucun acheteur')
            ->emptyStateIcon('heroicon-o-shopping-bag');
    }

    public static function getPages(): array
    {
        return ['index' => ListBuyerProfiles::route('/')];
    }
}
