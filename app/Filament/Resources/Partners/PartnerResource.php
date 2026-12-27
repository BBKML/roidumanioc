<?php

namespace App\Filament\Resources\Partners;

use App\Filament\Resources\Partners\Pages\ManagePartners;
use App\Filament\Support\ManagesPublicFiles;
use App\Models\Partner;
use App\Support\Uploads;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

/** Logos partenaires (bandeau défilant de la page /communaute). */
class PartnerResource extends Resource
{
    protected static ?string $model = Partner::class;

    protected static ?string $slug = 'partenaires';

    protected static ?string $modelLabel = 'partenaire';

    protected static ?string $pluralModelLabel = 'partenaires';

    protected static ?string $navigationLabel = 'Partenaires';

    protected static string|UnitEnum|null $navigationGroup = 'Contenu du site';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Nom')->required()->maxLength(120),
            FileUpload::make('logo_path')->label('Logo')
                ->image()->acceptedFileTypes(Uploads::IMAGE_TYPES)->disk('public')->directory('partners')->maxSize(2048)->imagePreviewHeight('100'),
            Toggle::make('is_published')->label('Affiché sur le site')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->reorderable('position')
            ->paginated(false)
            ->columns([
                ImageColumn::make('logo_path')->label('')->disk('public')->imageHeight(40),
                TextColumn::make('name')->label('Partenaire')->weight('bold'),
                ToggleColumn::make('is_published')->label('Affiché'),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier')
                    ->before(fn (Partner $record, array $data) => $record->logo_path && $record->logo_path !== ($data['logo_path'] ?? null)
                        ? Storage::disk('public')->delete($record->logo_path)
                        : null),
                DeleteAction::make()->label('Supprimer')->iconButton()
                    ->after(fn (Partner $record) => ManagesPublicFiles::deletePublicFiles($record, ['logo_path'])),
            ])
            ->emptyStateHeading('Aucun partenaire');
    }

    public static function getPages(): array
    {
        return ['index' => ManagePartners::route('/')];
    }
}
