<?php

namespace App\Filament\Resources\RegistrationForms;

use App\Enums\RegistrationFormStatus;
use App\Filament\Resources\RegistrationForms\Pages\CreateRegistrationForm;
use App\Filament\Resources\RegistrationForms\Pages\EditRegistrationForm;
use App\Filament\Resources\RegistrationForms\Pages\ListRegistrationForms;
use App\Filament\Resources\RegistrationForms\Schemas\RegistrationFormForm;
use App\Filament\Resources\RegistrationLeads\RegistrationLeadResource;
use App\Filament\Support\ManagesPublicFiles;
use App\Models\RegistrationForm;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Formulaires d'inscription des campagnes réseaux sociaux : une page publique par campagne
 * (`/inscription/{slug}`), les soumissions arrivent dans « Prospects ».
 */
class RegistrationFormResource extends Resource
{
    protected static ?string $model = RegistrationForm::class;

    protected static ?string $slug = 'formulaires';

    protected static ?string $modelLabel = 'formulaire d\'inscription';

    protected static ?string $pluralModelLabel = 'formulaires d\'inscription';

    protected static ?string $navigationLabel = 'Formulaires d\'inscription';

    protected static string|UnitEnum|null $navigationGroup = 'Campagnes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return RegistrationFormForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('leads'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')->label('Campagne')->searchable()->weight('bold')->wrap()
                    ->description(fn (RegistrationForm $record): string => '/inscription/'.$record->slug),
                TextColumn::make('leads_count')->label('Prospects')->alignCenter()->sortable()
                    ->url(fn (RegistrationForm $record): string => RegistrationLeadResource::getUrl('index', [
                        'tab' => 'tous',
                        'filters' => ['registration_form_id' => ['value' => $record->getKey()]],
                    ])),
                TextColumn::make('early_bird_deadline')->label('Fin « premiers inscrits »')->dateTime('d/m/Y H:i')
                    ->placeholder('—')->toggleable(),
                TextColumn::make('status')->label('Statut')->badge(),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier'),
                ActionGroup::make([
                    Action::make('open')->label('Ouvrir la page publique')->icon('heroicon-m-arrow-top-right-on-square')
                        ->url(fn (RegistrationForm $record): string => $record->publicUrl(), shouldOpenInNewTab: true),
                    self::togglePublishAction(),
                    DeleteAction::make()->label('Supprimer')
                        ->disabled(fn (RegistrationForm $record): bool => $record->leads_count > 0)
                        ->tooltip(fn (RegistrationForm $record): ?string => $record->leads_count > 0
                            ? 'Ce formulaire a déjà des prospects : dépubliez-le plutôt.' : null)
                        ->before(function (RegistrationForm $record, DeleteAction $action): void {
                            if ($record->leads()->exists()) {
                                Notification::make()->danger()->title('Impossible de supprimer : ce formulaire a déjà des prospects. Dépubliez-le plutôt.')->send();
                                $action->cancel();
                            }
                        })
                        ->after(fn (RegistrationForm $record) => ManagesPublicFiles::deletePublicFiles($record, ['cover_image_path'])),
                ]),
            ])
            ->emptyStateHeading('Aucun formulaire')
            ->emptyStateDescription('Créez une page d\'inscription pour votre prochaine campagne : partagez son lien sur WhatsApp, Facebook ou TikTok.')
            ->emptyStateIcon('heroicon-o-clipboard-document-check');
    }

    public static function togglePublishAction(): Action
    {
        return Action::make('togglePublish')
            ->label(fn (RegistrationForm $record): string => $record->status === RegistrationFormStatus::Publiee ? 'Repasser en brouillon' : 'Publier')
            ->icon(fn (RegistrationForm $record): string => $record->status === RegistrationFormStatus::Publiee ? 'heroicon-m-eye-slash' : 'heroicon-m-globe-alt')
            ->action(function (RegistrationForm $record): void {
                $record->update(['status' => $record->status === RegistrationFormStatus::Publiee
                    ? RegistrationFormStatus::Brouillon
                    : RegistrationFormStatus::Publiee]);
                Notification::make()->success()
                    ->title($record->status === RegistrationFormStatus::Publiee ? 'Formulaire publié' : 'Formulaire repassé en brouillon')->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRegistrationForms::route('/'),
            'create' => CreateRegistrationForm::route('/creer'),
            'edit' => EditRegistrationForm::route('/{record}/modifier'),
        ];
    }
}
