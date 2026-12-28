<?php

namespace App\Filament\Espace\Resources\CropOffers;

use App\Enums\CropOfferStatus;
use App\Enums\CropUnit;
use App\Filament\Espace\Resources\CropOffers\Pages\CreateCropOffer;
use App\Filament\Espace\Resources\CropOffers\Pages\EditCropOffer;
use App\Filament\Espace\Resources\CropOffers\Pages\ListCropOffers;
use App\Filament\Espace\Support\EspaceResource;
use App\Models\CropOffer;
use App\Support\Uploads;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * « Mes offres » du producteur (catalogue interne — alimente `/produits`, `/producteurs`
 * et la mise en relation). Reprend les règles de l'ancien `Producer\OfferForm` :
 *
 * - uniquement les offres du profil producteur connecté (`getEloquentQuery()`), modifiables
 *   et supprimables selon `CropOfferPolicy` (propriétaire) ;
 * - 5 photos au plus (disque `public`, `crop-offers/`), fichier supprimé quand la photo est
 *   retirée ; grille de prix dégressive de 10 paliers au plus, quantités minimales
 *   distinctes et croissantes ;
 * - jamais de coordonnées du producteur sur une offre — seule la zone (`location`) ;
 * - rate limit : 6 enregistrements par minute (création et modification).
 */
class CropOfferResource extends EspaceResource
{
    public const MAX_PHOTOS = 5;

    public const MAX_PRICE_TIERS = 10;

    protected static ?string $model = CropOffer::class;

    protected static ?string $slug = 'producteur/offres';

    protected static ?string $modelLabel = 'offre';

    protected static ?string $pluralModelLabel = 'mes offres';

    protected static ?string $navigationLabel = 'Mes offres';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static string|UnitEnum|null $navigationGroup = 'Espace producteur';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'product_name';

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->isProducer();
    }

    public static function canCreate(): bool
    {
        return (bool) auth()->user()?->isProducer();
    }

    public static function getEloquentQuery(): Builder
    {
        $profileId = auth()->user()?->producerProfile?->id;

        return parent::getEloquentQuery()->where('producer_profile_id', $profileId ?? 0);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Grid::make(1)
                    ->columnSpan(['default' => 3, 'lg' => 2])
                    ->schema([
                        Section::make('Produit')
                            ->columns(2)
                            ->schema([
                                TextInput::make('product_name')
                                    ->label('Produit')
                                    ->placeholder('Ex. Manioc frais, Attiéké, Poulet bicyclette…')
                                    ->required()
                                    ->maxLength(150)
                                    ->columnSpanFull(),
                                TextInput::make('variety')
                                    ->label('Variété (facultatif)')
                                    ->maxLength(100),
                                TextInput::make('quality_grade')
                                    ->label('Qualité / grade (facultatif)')
                                    ->placeholder('Ex. Premier choix, Bio')
                                    ->maxLength(100),
                                Textarea::make('description')
                                    ->label('Description (facultatif)')
                                    ->rows(4)
                                    ->maxLength(2000)
                                    ->columnSpanFull(),
                            ]),
                        Section::make('Quantité et prix')
                            ->columns(2)
                            ->schema([
                                TextInput::make('quantity')
                                    ->label('Quantité disponible')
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
                                TextInput::make('min_order_quantity')
                                    ->label('Commande minimale (facultatif)')
                                    ->numeric()
                                    ->minValue(0.01)
                                    ->maxValue(99999999.99),
                                TextInput::make('price_indicative')
                                    ->label('Prix indicatif par unité (facultatif)')
                                    ->helperText('Laissez vide pour « prix à convenir ».')
                                    ->integer()
                                    ->minValue(1)
                                    ->suffix('FCFA'),
                                Repeater::make('priceTiers')
                                    ->label('Prix dégressifs (facultatif)')
                                    ->helperText('Un prix par unité à partir d\'une quantité minimale, du plus petit palier au plus grand.')
                                    ->relationship()
                                    ->orderColumn('position')
                                    ->reorderable(false)
                                    ->schema([
                                        TextInput::make('min_quantity')
                                            ->label('À partir de (quantité)')
                                            ->numeric()
                                            ->minValue(0.01)
                                            ->maxValue(99999999.99)
                                            ->required(),
                                        TextInput::make('price')
                                            ->label('Prix par unité')
                                            ->integer()
                                            ->minValue(1)
                                            ->suffix('FCFA')
                                            ->required(),
                                    ])
                                    ->columns(2)
                                    ->defaultItems(0)
                                    ->maxItems(self::MAX_PRICE_TIERS)
                                    ->addActionLabel('Ajouter un palier')
                                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                        $quantities = collect($value)->pluck('min_quantity')
                                            ->filter(fn ($q) => $q !== null && $q !== '')
                                            ->map(fn ($q) => (float) $q)
                                            ->values();

                                        if ($quantities->count() !== $quantities->unique()->count()) {
                                            $fail('Deux paliers ne peuvent pas avoir la même quantité minimale.');

                                            return;
                                        }

                                        if ($quantities->all() !== $quantities->sort()->values()->all()) {
                                            $fail('Les paliers doivent être triés par quantité minimale croissante.');
                                        }
                                    })
                                    ->columnSpanFull(),
                            ]),
                        Section::make('Photos')
                            ->description('Jusqu\'à '.self::MAX_PHOTOS.' photos — la première sert de vignette dans le catalogue.')
                            ->schema([
                                FileUpload::make('photo_paths')
                                    ->hiddenLabel()
                                    ->image()->acceptedFileTypes(Uploads::IMAGE_TYPES)
                                    ->multiple()
                                    ->reorderable()
                                    ->appendFiles()
                                    ->panelLayout('grid')
                                    ->maxFiles(self::MAX_PHOTOS)
                                    ->maxSize(4096)
                                    ->disk('public')
                                    ->directory('crop-offers')
                                    ->dehydrated(false)
                                    ->loadStateFromRelationshipsUsing(function (FileUpload $component, ?CropOffer $record): void {
                                        $component->state($record?->photos->pluck('path')->all() ?? []);
                                    })
                                    ->saveRelationshipsUsing(function (CropOffer $record, ?array $state): void {
                                        static::syncPhotos($record, array_values($state ?? []));
                                    }),
                            ]),
                    ]),
                Grid::make(1)
                    ->columnSpan(['default' => 3, 'lg' => 1])
                    ->schema([
                        Section::make('Publication')
                            ->schema([
                                Select::make('status')
                                    ->label('Statut')
                                    ->options(CropOfferStatus::class)
                                    ->default(CropOfferStatus::Brouillon->value)
                                    ->helperText('« Publiée » : visible dans le catalogue public.')
                                    ->required()
                                    ->native(false),
                                Toggle::make('is_available')
                                    ->label('Disponible')
                                    ->helperText('Désactivez en cas de rupture temporaire, sans dépublier l\'offre.')
                                    ->default(true),
                                DatePicker::make('available_from')
                                    ->label('Disponible à partir du (facultatif)')
                                    ->native(false)
                                    ->displayFormat('d/m/Y'),
                                TextInput::make('location')
                                    ->label('Zone')
                                    ->helperText('Seule la zone est affichée — jamais vos coordonnées.')
                                    ->default(fn (): ?string => auth()->user()?->producerProfile?->zone)
                                    ->required()
                                    ->maxLength(150),
                            ]),
                    ]),
            ]);
    }

    /**
     * Aligne les lignes `crop_offer_photos` sur l'état du champ : photos retirées (fichier
     * effacé du disque), nouvelles photos, ordre.
     *
     * @param  list<string>  $paths
     */
    public static function syncPhotos(CropOffer $offer, array $paths): void
    {
        $paths = array_slice(array_values(array_unique(array_filter($paths))), 0, self::MAX_PHOTOS);

        foreach ($offer->photos()->get() as $photo) {
            if (! in_array($photo->path, $paths, true)) {
                Storage::disk('public')->delete($photo->path);
                $photo->delete();
            }
        }

        foreach ($paths as $position => $path) {
            $offer->photos()->updateOrCreate(['path' => $path], ['position' => $position + 1]);
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('photos'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('')
                    ->state(fn (CropOffer $record): ?string => $record->photos->first()?->path)
                    ->disk('public')
                    ->defaultImageUrl(asset('img/champ-manioc.jpg'))
                    ->imageSize(48)
                    ->square(),
                TextColumn::make('product_name')
                    ->label('Produit')
                    ->description(fn (CropOffer $record): ?string => $record->variety)
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('quantity')
                    ->label('Quantité')
                    ->formatStateUsing(fn (CropOffer $record): string => rtrim(rtrim(number_format((float) $record->quantity, 2, ',', ' '), '0'), ',').' '.$record->unit->label()),
                TextColumn::make('price_indicative')
                    ->label('Prix indicatif')
                    ->formatStateUsing(fn (?int $state): string => $state ? number_format($state, 0, ',', ' ').' FCFA' : 'À convenir')
                    ->placeholder('À convenir'),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge(),
                ToggleColumn::make('is_available')
                    ->label('Disponible')
                    ->afterStateUpdated(fn () => Notification::make()->title('Disponibilité mise à jour.')->success()->send()),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(CropOfferStatus::class),
            ])
            ->recordActions([
                Action::make('public')
                    ->label('Voir en ligne')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (CropOffer $record): string => route('products.show', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (CropOffer $record): bool => $record->status === CropOfferStatus::Publiee),
                EditAction::make(),
                DeleteAction::make()
                    ->modalHeading('Supprimer cette offre ?'),
            ])
            ->emptyStateIcon('heroicon-o-cube')
            ->emptyStateHeading('Vous n\'avez encore publié aucune offre')
            ->emptyStateDescription('Récoltes, élevage, boutures, produits transformés, intrants : publiez ce que vous vendez.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCropOffers::route('/'),
            'create' => CreateCropOffer::route('/creer'),
            'edit' => EditCropOffer::route('/{record}/modifier'),
        ];
    }

    /** Garde-fou partagé par la création et la modification (6 enregistrements / minute). */
    public static function ensureNotRateLimited(): void
    {
        $key = 'offer-save:'.auth()->id();

        if (RateLimiter::tooManyAttempts($key, 6)) {
            throw ValidationException::withMessages([
                'data.product_name' => 'Trop de modifications. Réessayez plus tard.',
            ]);
        }

        RateLimiter::hit($key, 60);
    }

    public static function canGloballySearch(): bool
    {
        return false;
    }
}
