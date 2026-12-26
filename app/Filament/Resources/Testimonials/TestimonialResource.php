<?php

namespace App\Filament\Resources\Testimonials;

use App\Filament\Resources\Testimonials\Pages\ManageTestimonials;
use App\Models\Testimonial;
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

/** Citations des membres (section Communauté de l'accueil et page /communaute). */
class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static ?string $slug = 'temoignages';

    protected static ?string $modelLabel = 'témoignage';

    protected static ?string $pluralModelLabel = 'témoignages';

    protected static ?string $navigationLabel = 'Témoignages';

    protected static string|UnitEnum|null $navigationGroup = 'Contenu du site · Listes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Fieldset::make('Citation')->columns(['default' => 1, 'md' => 2])->schema([
                Textarea::make('quote')->label('Français')->required()->maxLength(600)->rows(4),
                Textarea::make('quote_en')->label('English')->maxLength(600)->rows(4)->placeholder('Vide = texte français repris'),
            ]),
            TextInput::make('author_name')->label('Auteur')->required()->maxLength(120)->placeholder('Prénom N.'),
            Fieldset::make('Rôle de l\'auteur')->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('author_role')->label('Français')->maxLength(120)->placeholder('Productrice · Yamoussoukro'),
                TextInput::make('author_role_en')->label('English')->maxLength(120),
            ]),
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
                TextColumn::make('quote')->label('Citation')->limit(120)->wrap()
                    ->description(fn (Testimonial $record): string => trim($record->author_name.' · '.$record->author_role, ' ·')),
                ToggleColumn::make('is_published')->label('Affiché'),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier'),
                DeleteAction::make()->label('Supprimer')->iconButton(),
            ])
            ->emptyStateHeading('Aucun témoignage');
    }

    public static function getPages(): array
    {
        return ['index' => ManageTestimonials::route('/')];
    }
}
