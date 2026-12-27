<?php

namespace App\Filament\Resources\Events;

use App\Enums\EventStatus;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Support\ManagesPublicFiles;
use App\Models\Event;
use App\Support\Uploads;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Événements affichés sur /evenements (lives, visites terrain, ateliers…). */
class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static ?string $slug = 'evenements';

    protected static ?string $modelLabel = 'événement';

    protected static ?string $pluralModelLabel = 'événements';

    protected static ?string $navigationLabel = 'Événements';

    protected static string|UnitEnum|null $navigationGroup = 'Contenu du site';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'title';

    public const FILE_FIELDS = ['image_path'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Section::make()->columnSpan(['lg' => 2])->schema([
                    TextInput::make('title')->label('Titre')->required()->maxLength(160),
                    Grid::make(2)->schema([
                        TextInput::make('type')->label('Type')->required()->maxLength(40)->default('Live')
                            ->datalist(['Live', 'Visite terrain', 'Atelier', 'Webinaire', 'Salon']),
                        DatePicker::make('starts_at')->label('Date')->native(false)->displayFormat('d/m/Y')
                            ->helperText('Sert au tri chronologique.'),
                    ]),
                    TextInput::make('date_label')->label('Date affichée')->maxLength(60)
                        ->placeholder('Ex. Samedi 14 mars · 10 h')
                        ->helperText('Texte libre montré sur le site (facultatif).'),
                    TextInput::make('link')->label('Lien (inscription, live…)')->url()->maxLength(255),
                    Textarea::make('description')->label('Description')->rows(4)->maxLength(2000),
                ]),
                Section::make()->columnSpan(['lg' => 1])->schema([
                    ToggleButtons::make('status')->label('Statut')->options(EventStatus::class)
                        ->default(EventStatus::Planifie->value)->inline()->required(),
                    FileUpload::make('image_path')->label('Image')
                        ->image()->acceptedFileTypes(Uploads::IMAGE_TYPES)->imageEditor()->disk('public')->directory('events')
                        ->maxSize(4096)->imagePreviewHeight('160'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            // Même ordre que l'ancien écran : les événements datés d'abord, chronologiquement.
            ->modifyQueryUsing(fn (Builder $query) => $query->orderByRaw('starts_at is null')->orderBy('starts_at')->orderBy('position'))
            ->columns([
                ImageColumn::make('image_path')->label('')->disk('public')
                    ->imageWidth(64)->imageHeight(44)->extraImgAttributes(['style' => 'object-fit:cover;border-radius:.5rem']),
                TextColumn::make('title')->label('Événement')->searchable()->weight('bold')->wrap()
                    ->description(fn (Event $record): string => $record->type),
                TextColumn::make('starts_at')->label('Date')->date('d/m/Y')->placeholder('—')
                    ->description(fn (Event $record): ?string => $record->date_label),
                TextColumn::make('status')->label('Statut')->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(EventStatus::class),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier'),
                ActionGroup::make([
                    DeleteAction::make()->label('Supprimer')
                        ->after(fn (Event $record) => ManagesPublicFiles::deletePublicFiles($record, self::FILE_FIELDS)),
                ]),
            ])
            ->emptyStateHeading('Aucun événement')
            ->emptyStateIcon('heroicon-o-calendar-days');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEvents::route('/'),
            'create' => CreateEvent::route('/creer'),
            'edit' => EditEvent::route('/{record}/modifier'),
        ];
    }
}
