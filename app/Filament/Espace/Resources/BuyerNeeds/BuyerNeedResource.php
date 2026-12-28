<?php

namespace App\Filament\Espace\Resources\BuyerNeeds;

use App\Enums\BuyerNeedStatus;
use App\Enums\CropUnit;
use App\Filament\Espace\Resources\BuyerNeeds\Pages\CreateBuyerNeed;
use App\Filament\Espace\Resources\BuyerNeeds\Pages\EditBuyerNeed;
use App\Filament\Espace\Resources\BuyerNeeds\Pages\ListBuyerNeeds;
use App\Filament\Espace\Resources\BuyerNeeds\Pages\NeedQuotes;
use App\Filament\Espace\Support\EspaceResource;
use App\Models\BuyerNeed;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * « Mes besoins » de l'acheteur (symétrique des offres producteur). Mêmes règles que
 * l'ancien `Buyer\NeedForm` : uniquement les besoins du profil acheteur connecté,
 * `BuyerNeedPolicy` (propriétaire), aucune coordonnée personnelle sur un besoin, rate limit
 * 6 enregistrements / minute. Chaque besoin a sa page « Devis reçus » pour comparer les
 * réponses des producteurs (§7).
 */
class BuyerNeedResource extends EspaceResource
{
    protected static ?string $model = BuyerNeed::class;

    protected static ?string $slug = 'acheteur/besoins';

    protected static ?string $modelLabel = 'besoin';

    protected static ?string $pluralModelLabel = 'mes besoins';

    protected static ?string $navigationLabel = 'Mes besoins';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Espace acheteur';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'product_wanted';

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->isBuyer();
    }

    public static function canCreate(): bool
    {
        return (bool) auth()->user()?->isBuyer();
    }

    public static function canGloballySearch(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $profileId = auth()->user()?->buyerProfile?->id;

        return parent::getEloquentQuery()->where('buyer_profile_id', $profileId ?? 0);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Ce que vous recherchez')
                    ->columns(2)
                    ->schema([
                        TextInput::make('product_wanted')
                            ->label('Produit recherché')
                            ->placeholder('Ex. Manioc frais, Maïs, Poulets de chair…')
                            ->required()
                            ->maxLength(150)
                            ->columnSpanFull(),
                        TextInput::make('quantity')
                            ->label('Quantité')
                            ->numeric()
                            ->minValue(0.01)
                            ->maxValue(99999999.99)
                            ->required(),
                        Select::make('unit')
                            ->label('Unité')
                            ->options(CropUnit::class)
                            ->default(CropUnit::Kg->value)
                            ->required()
                            ->native(false),
                        ToggleButtons::make('frequency')
                            ->label('Fréquence')
                            ->options(['ponctuel' => 'Ponctuel', 'recurrent' => 'Récurrent'])
                            ->default('ponctuel')
                            ->inline()
                            ->required(),
                        DatePicker::make('wanted_date')
                            ->label('Souhaité pour le (facultatif)')
                            ->helperText('Passée cette date, le besoin expire automatiquement.')
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                        TextInput::make('quality_desc')
                            ->label('Qualité attendue (facultatif)')
                            ->maxLength(255),
                        TextInput::make('budget_indicative')
                            ->label('Budget indicatif (facultatif)')
                            ->integer()
                            ->minValue(1)
                            ->suffix('FCFA'),
                        TextInput::make('location')
                            ->label('Zone de livraison')
                            ->helperText('Seule la zone est affichée — jamais vos coordonnées.')
                            ->default(fn (): ?string => auth()->user()?->buyerProfile?->zone)
                            ->required()
                            ->maxLength(150),
                        Select::make('status')
                            ->label('Statut')
                            ->options(BuyerNeedStatus::class)
                            ->default(BuyerNeedStatus::Ouvert->value)
                            ->helperText('« Ouvert » : visible dans le catalogue public des besoins.')
                            ->required()
                            ->native(false),
                        Textarea::make('description')
                            ->label('Précisions (facultatif)')
                            ->rows(4)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('connectionRequests as quotes_count'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('product_wanted')
                    ->label('Produit recherché')
                    ->searchable()
                    ->weight('medium')
                    ->description(fn (BuyerNeed $record): string => $record->frequency === 'recurrent' ? 'Récurrent' : 'Ponctuel'),
                TextColumn::make('quantity')
                    ->label('Quantité')
                    ->formatStateUsing(fn (BuyerNeed $record): string => rtrim(rtrim(number_format((float) $record->quantity, 2, ',', ' '), '0'), ',').' '.$record->unit->label()),
                TextColumn::make('wanted_date')
                    ->label('Pour le')
                    ->date('d/m/Y')
                    ->placeholder('—'),
                TextColumn::make('quotes_count')
                    ->label('Devis reçus')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'gray')
                    ->url(fn (BuyerNeed $record): string => static::getUrl('quotes', ['record' => $record])),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(BuyerNeedStatus::class),
            ])
            ->recordActions([
                Action::make('quotes')
                    ->label('Devis')
                    ->icon('heroicon-m-scale')
                    ->color('gray')
                    ->url(fn (BuyerNeed $record): string => static::getUrl('quotes', ['record' => $record])),
                EditAction::make(),
                DeleteAction::make()->modalHeading('Supprimer ce besoin ?'),
            ])
            ->emptyStateIcon('heroicon-o-clipboard-document-list')
            ->emptyStateHeading('Vous n\'avez encore publié aucun besoin')
            ->emptyStateDescription('Décrivez ce que vous recherchez : les producteurs intéressés vous répondent avec leur proposition.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBuyerNeeds::route('/'),
            'create' => CreateBuyerNeed::route('/creer'),
            'edit' => EditBuyerNeed::route('/{record}/modifier'),
            'quotes' => NeedQuotes::route('/{record}/devis'),
        ];
    }

    /** Garde-fou partagé par la création et la modification (6 enregistrements / minute). */
    public static function ensureNotRateLimited(): void
    {
        $key = 'need-save:'.auth()->id();

        if (RateLimiter::tooManyAttempts($key, 6)) {
            throw ValidationException::withMessages([
                'data.product_wanted' => 'Trop de modifications. Réessayez plus tard.',
            ]);
        }

        RateLimiter::hit($key, 60);
    }
}
