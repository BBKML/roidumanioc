<?php

namespace App\Filament\Resources\BuyerNeeds;

use App\Enums\BuyerNeedStatus;
use App\Filament\Resources\BuyerNeeds\Pages\ListBuyerNeeds;
use App\Models\BuyerNeed;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Besoins acheteur : seul pouvoir admin = fermer un besoin problématique / le rouvrir. */
class BuyerNeedResource extends Resource
{
    protected static ?string $model = BuyerNeed::class;

    protected static ?string $slug = 'besoins';

    protected static ?string $modelLabel = 'besoin';

    protected static ?string $pluralModelLabel = 'besoins';

    protected static ?string $navigationLabel = 'Besoins des acheteurs';

    protected static string|UnitEnum|null $navigationGroup = 'Mise en relation';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'product_wanted';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('buyerProfile')->withCount('connectionRequests'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('product_wanted')->label('Produit recherché')->searchable()->sortable()->weight('bold'),
                TextColumn::make('buyerProfile.company_name')->label('Acheteur')->searchable()->placeholder('—'),
                TextColumn::make('quantity')->label('Quantité')
                    ->formatStateUsing(fn ($state, BuyerNeed $record): string => rtrim(rtrim(number_format((float) $state, 2, ',', ' '), '0'), ',').' '.$record->unit?->label()),
                TextColumn::make('budget_indicative')->label('Budget')->formatStateUsing(fn ($state) => $state ? Money::fcfa($state) : '—')->sortable(),
                TextColumn::make('location')->label('Lieu')->searchable()->toggleable(),
                TextColumn::make('wanted_date')->label('Souhaité pour')->date('d/m/Y')->sortable()->placeholder('—'),
                TextColumn::make('connection_requests_count')->label('Devis reçus')->alignCenter(),
                TextColumn::make('status')->label('Statut')->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(BuyerNeedStatus::class),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('close')->label('Fermer')->icon('heroicon-m-lock-closed')->color('danger')
                        ->visible(fn (BuyerNeed $record): bool => $record->status !== BuyerNeedStatus::Ferme)
                        ->requiresConfirmation()
                        ->action(function (BuyerNeed $record): void {
                            $record->update(['status' => BuyerNeedStatus::Ferme]);
                            Notification::make()->success()->title('Besoin fermé')->send();
                        }),
                    Action::make('reopen')->label('Rouvrir')->icon('heroicon-m-lock-open')->color('success')
                        ->visible(fn (BuyerNeed $record): bool => $record->status === BuyerNeedStatus::Ferme)
                        ->requiresConfirmation()
                        ->action(function (BuyerNeed $record): void {
                            $record->update(['status' => BuyerNeedStatus::Ouvert]);
                            Notification::make()->success()->title('Besoin rouvert')->send();
                        }),
                ]),
            ])
            ->emptyStateHeading('Aucun besoin')
            ->emptyStateIcon('heroicon-o-magnifying-glass');
    }

    public static function getPages(): array
    {
        return ['index' => ListBuyerNeeds::route('/')];
    }
}
