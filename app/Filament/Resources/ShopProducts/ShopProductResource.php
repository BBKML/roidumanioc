<?php

namespace App\Filament\Resources\ShopProducts;

use App\Filament\Resources\ShopProducts\Pages\CreateShopProduct;
use App\Filament\Resources\ShopProducts\Pages\EditShopProduct;
use App\Filament\Resources\ShopProducts\Pages\ListShopProducts;
use App\Filament\Support\ManagesPublicFiles;
use App\Models\ShopProduct;
use App\Support\Money;
use App\Support\Uploads;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Produits de la boutique officielle (paiement en ligne vérifié ou à la livraison). Le stock
 * est réservé/réintégré automatiquement par les commandes (`Order::booted()`), on ne fait ici
 * que le catalogue.
 */
class ShopProductResource extends Resource
{
    protected static ?string $model = ShopProduct::class;

    protected static ?string $slug = 'boutique';

    protected static ?string $modelLabel = 'produit';

    protected static ?string $pluralModelLabel = 'produits de la boutique';

    protected static ?string $navigationLabel = 'Boutique';

    protected static string|UnitEnum|null $navigationGroup = 'Boutique & marketplace';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public const FILE_FIELDS = ['image_path'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Section::make()->columnSpan(['lg' => 2])->schema([
                    TextInput::make('name')->label('Nom du produit')->required()->maxLength(160),
                    TextInput::make('category')->label('Catégorie')->required()->maxLength(60)
                        ->datalist(fn () => ShopProduct::query()->distinct()->orderBy('category')->pluck('category')->filter()->all()),
                    Grid::make(2)->schema([
                        TextInput::make('price')->label('Prix')->numeric()->integer()->minValue(0)->required()->suffix('FCFA'),
                        TextInput::make('stock')->label('Stock')->numeric()->integer()->minValue(0)->required()->default(0)
                            ->helperText('Réservé à chaque commande, réintégré à l\'annulation.'),
                    ]),
                    Textarea::make('description')->label('Description')->rows(4)->maxLength(2000),
                ]),
                Section::make()->columnSpan(['lg' => 1])->schema([
                    Toggle::make('is_active')->label('En vente sur le site')->default(true),
                    FileUpload::make('image_path')->label('Photo')
                        ->image()->acceptedFileTypes(Uploads::IMAGE_TYPES)->imageEditor()->disk('public')->directory('shop-products')
                        ->maxSize(4096)->imagePreviewHeight('160'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->reorderable('position')
            ->columns([
                ImageColumn::make('photo')->label('')->state(fn (ShopProduct $record): ?string => $record->imageUrl())
                    ->imageWidth(56)->imageHeight(56)->extraImgAttributes(['style' => 'object-fit:cover;border-radius:.5rem']),
                TextColumn::make('name')->label('Produit')->searchable()->sortable()->weight('bold')
                    ->description(fn (ShopProduct $record): string => $record->category),
                TextColumn::make('price')->label('Prix')->sortable()->formatStateUsing(fn (int $state): string => Money::fcfa($state)),
                TextColumn::make('stock')->label('Stock')->sortable()->badge()
                    ->color(fn (ShopProduct $record): string => $record->stock === 0 ? 'danger' : ($record->isLowStock() ? 'warning' : 'success')),
                TextColumn::make('is_active')->label('Statut')->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'En vente' : 'Masqué')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('En vente')->trueLabel('En vente')->falseLabel('Masqués'),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier'),
                ActionGroup::make([
                    Action::make('toggleActive')
                        ->label(fn (ShopProduct $record): string => $record->is_active ? 'Masquer du site' : 'Remettre en vente')
                        ->icon(fn (ShopProduct $record): string => $record->is_active ? 'heroicon-m-eye-slash' : 'heroicon-m-eye')
                        ->action(function (ShopProduct $record): void {
                            $record->update(['is_active' => ! $record->is_active]);
                            Notification::make()->success()->title($record->is_active ? 'Produit remis en vente' : 'Produit masqué')->send();
                        }),
                    DeleteAction::make()->label('Supprimer')
                        ->modalDescription('Le produit disparaît de la boutique. Les commandes passées gardent leur libellé.')
                        ->after(fn (ShopProduct $record) => ManagesPublicFiles::deletePublicFiles($record, self::FILE_FIELDS)),
                ]),
            ])
            ->emptyStateHeading('Aucun produit')
            ->emptyStateDescription('Ajoutez votre premier produit à la boutique officielle.')
            ->emptyStateIcon('heroicon-o-shopping-bag');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopProducts::route('/'),
            'create' => CreateShopProduct::route('/creer'),
            'edit' => EditShopProduct::route('/{record}/modifier'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'category'];
    }
}
