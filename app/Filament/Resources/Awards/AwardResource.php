<?php

namespace App\Filament\Resources\Awards;

use App\Filament\Resources\Awards\Pages\ManageAwards;
use App\Models\Award;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Prix et distinctions (section Distinctions de l'accueil, page /fondateur, /formations). */
class AwardResource extends Resource
{
    protected static ?string $model = Award::class;

    protected static ?string $slug = 'distinctions';

    protected static ?string $modelLabel = 'distinction';

    protected static ?string $pluralModelLabel = 'distinctions';

    protected static ?string $navigationLabel = 'Distinctions';

    protected static string|UnitEnum|null $navigationGroup = 'Contenu du site · Listes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('year')->label('Année')->maxLength(20)->default((string) now()->year),
            Fieldset::make('Titre')->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('title')->label('Français')->required()->maxLength(160),
                TextInput::make('title_en')->label('English')->maxLength(160)->placeholder('Vide = texte français repris'),
            ]),
            Fieldset::make('Description')->columns(['default' => 1, 'md' => 2])->schema([
                Textarea::make('description')->label('Français')->maxLength(600)->rows(3),
                Textarea::make('description_en')->label('English')->maxLength(600)->rows(3),
            ]),
            Toggle::make('is_published')->label('Affichée sur le site')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->reorderable('position')
            ->paginated(false)
            ->columns([
                TextColumn::make('year')->label('Année')->badge()->color('warning'),
                TextColumn::make('title')->label('Distinction')->weight('bold')->wrap()
                    ->description(fn (Award $record): ?string => $record->description),
                ToggleColumn::make('is_published')->label('Affichée'),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier'),
                DeleteAction::make()->label('Supprimer')->iconButton(),
            ])
            ->emptyStateHeading('Aucune distinction');
    }

    public static function getPages(): array
    {
        return ['index' => ManageAwards::route('/')];
    }
}
