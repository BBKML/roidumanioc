<?php

namespace App\Filament\Resources\Formations\Tables;

use App\Enums\FormationStatus;
use App\Filament\Espace\Pages\CoursePlayer;
use App\Filament\Resources\Formations\FormationResource;
use App\Models\Formation;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FormationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'lessons',
                'modules',
                'enrollments as validated_count' => fn (Builder $q) => $q->where('status', 'validee'),
            ]))
            ->defaultSort('position')
            ->reorderable('position')
            ->recordUrl(fn (Formation $record): string => FormationResource::getUrl('curriculum', ['record' => $record]))
            ->columns([
                ImageColumn::make('cover')->label('')->state(fn (Formation $record): ?string => $record->imageUrl())
                    ->imageWidth(72)->imageHeight(48)->extraImgAttributes(['style' => 'object-fit:cover;border-radius:.5rem']),
                TextColumn::make('title')->label('Formation')->searchable()->sortable()->weight('bold')->wrap()
                    ->description(fn (Formation $record): string => $record->category),
                TextColumn::make('price')->label('Prix')->sortable()
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? Money::fcfa($state) : 'Gratuite')
                    ->badge()->color(fn (int $state): string => $state > 0 ? 'warning' : 'success'),
                TextColumn::make('programme')->label('Programme')
                    ->state(fn (Formation $record): string => $record->modules_count.' module(s) · '.$record->lessons_count.' leçon(s)'),
                TextColumn::make('validated_count')->label('Apprenants')->sortable()->alignCenter(),
                TextColumn::make('status')->label('Statut')->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(FormationStatus::class),
                TrashedFilter::make()->label('Corbeille'),
            ])
            ->recordActions([
                Action::make('curriculum')->label('Programme')->icon('heroicon-m-queue-list')->color('primary')
                    ->url(fn (Formation $record): string => FormationResource::getUrl('curriculum', ['record' => $record])),
                ActionGroup::make([
                    EditAction::make()->label('Paramètres'),
                    Action::make('togglePublish')
                        ->label(fn (Formation $record): string => $record->isPublished() ? 'Repasser en brouillon' : 'Publier')
                        ->icon(fn (Formation $record): string => $record->isPublished() ? 'heroicon-m-eye-slash' : 'heroicon-m-globe-alt')
                        ->action(function (Formation $record): void {
                            if (! $record->isPublished() && ! $record->hasVisibleLessons()) {
                                Notification::make()->danger()
                                    ->title('Formation vide')
                                    ->body('Ajoutez au moins une leçon active dans le programme avant de publier la formation.')
                                    ->send();

                                return;
                            }

                            $record->update(['status' => $record->isPublished() ? FormationStatus::Brouillon : FormationStatus::Publiee]);
                            Notification::make()->success()->title($record->isPublished() ? 'Formation publiée' : 'Formation repassée en brouillon')->send();
                        }),
                    Action::make('salesPage')->label('Voir la page de vente')->icon('heroicon-m-arrow-top-right-on-square')
                        ->url(fn (Formation $record): string => route('formations.show', $record), shouldOpenInNewTab: true),
                    Action::make('preview')->label('Aperçu apprenant')->icon('heroicon-m-play-circle')
                        ->url(fn (Formation $record): string => CoursePlayer::getUrl(['formation' => $record]), shouldOpenInNewTab: true),
                    DeleteAction::make()->label('Mettre à la corbeille')
                        ->modalDescription('La formation disparaît du site. Les inscriptions et la progression sont conservées (restauration possible).'),
                    RestoreAction::make()->label('Restaurer'),
                ]),
            ])
            ->emptyStateHeading('Aucune formation')
            ->emptyStateDescription('Créez votre première formation, puis construisez son programme module par module.')
            ->emptyStateIcon('heroicon-o-academic-cap');
    }
}
