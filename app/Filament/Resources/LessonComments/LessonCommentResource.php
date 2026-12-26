<?php

namespace App\Filament\Resources\LessonComments;

use App\Filament\Espace\Pages\CoursePlayer;
use App\Filament\Resources\LessonComments\Pages\ListLessonComments;
use App\Models\LessonComment;
use App\Notifications\LessonCommentRepliedNotification;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Questions des apprenants sous les leçons : répondre (la réponse apparaît sous le
 * commentaire, l'apprenant est notifié dans sa cloche) ou masquer un message inapproprié.
 */
class LessonCommentResource extends Resource
{
    protected static ?string $model = LessonComment::class;

    protected static ?string $slug = 'commentaires';

    protected static ?string $modelLabel = 'commentaire';

    protected static ?string $pluralModelLabel = 'commentaires';

    protected static ?string $navigationLabel = 'Questions des apprenants';

    protected static string|UnitEnum|null $navigationGroup = 'Formations';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereNull('parent_id');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = LessonComment::awaitingReply()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Questions sans réponse';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'lesson.formation', 'replies.user']))
            ->defaultSort('created_at', 'desc')
            ->recordClasses(fn (LessonComment $record): ?string => $record->isHidden() ? 'rdm-row-muted' : null)
            ->columns([
                TextColumn::make('body')->label('Question')->wrap()->limit(160)->tooltip(fn (LessonComment $record): string => $record->body)
                    ->description(fn (LessonComment $record): ?string => ($last = $record->replies->last())
                        ? '↳ '.$last->user?->name.' : '.Str::limit($last->body, 90)
                        : null),
                TextColumn::make('user.name')->label('Apprenant')->searchable(),
                TextColumn::make('lesson.title')->label('Leçon')->wrap()
                    ->description(fn (LessonComment $record): ?string => $record->lesson?->formation?->title),
                TextColumn::make('state')->label('État')->badge()
                    ->state(fn (LessonComment $record): string => $record->isHidden() ? 'Masqué' : ($record->replies->isEmpty() ? 'À répondre' : 'Répondu'))
                    ->color(fn (string $state): string => match ($state) {
                        'À répondre' => 'warning',
                        'Masqué' => 'gray',
                        default => 'success',
                    }),
                TextColumn::make('created_at')->label('Posté')->since()->sortable(),
            ])
            ->recordActions([
                Action::make('reply')->label('Répondre')->icon('heroicon-m-arrow-uturn-left')->button()
                    ->visible(fn (LessonComment $record): bool => ! $record->isHidden())
                    ->modalHeading('Répondre à la question')
                    ->modalDescription(fn (LessonComment $record): string => '« '.Str::limit($record->body, 300).' »')
                    ->schema([
                        Textarea::make('body')->label('Votre réponse (visible par les apprenants de la formation)')->required()->rows(5)->maxLength(LessonComment::MAX_LENGTH),
                    ])
                    ->action(function (LessonComment $record, array $data): void {
                        $reply = $record->replies()->create([
                            'lesson_id' => $record->lesson_id,
                            'user_id' => auth()->id(),
                            'body' => trim($data['body']),
                        ]);

                        if ($record->user && $record->user_id !== auth()->id()) {
                            $record->user->notify(new LessonCommentRepliedNotification($reply));
                        }

                        Notification::make()->success()->title('Réponse publiée')->send();
                    }),
                ActionGroup::make([
                    Action::make('open')->label('Voir la leçon')->icon('heroicon-m-arrow-top-right-on-square')
                        ->url(fn (LessonComment $record): ?string => $record->lesson
                            ? CoursePlayer::getUrl(['formation' => $record->lesson->formation, 'lecon' => $record->lesson_id])
                            : null, shouldOpenInNewTab: true),
                    Action::make('hide')->label('Masquer')->icon('heroicon-m-eye-slash')->color('danger')
                        ->visible(fn (LessonComment $record): bool => ! $record->isHidden())
                        ->requiresConfirmation()
                        ->modalDescription('Le commentaire (et ses réponses) n\'est plus affiché aux apprenants. Il reste consultable ici.')
                        ->action(function (LessonComment $record): void {
                            $record->hide(auth()->user());
                            Notification::make()->success()->title('Commentaire masqué')->send();
                        }),
                    Action::make('unhide')->label('Réafficher')->icon('heroicon-m-eye')->color('success')
                        ->visible(fn (LessonComment $record): bool => $record->isHidden())
                        ->action(function (LessonComment $record): void {
                            $record->unhide();
                            Notification::make()->success()->title('Commentaire réaffiché')->send();
                        }),
                ]),
            ])
            ->emptyStateHeading('Aucune question pour l\'instant')
            ->emptyStateDescription('Activez les commentaires sur une leçon (Programme › Modifier la leçon) pour que les apprenants puissent poser leurs questions.')
            ->emptyStateIcon('heroicon-o-chat-bubble-left-right');
    }

    public static function getPages(): array
    {
        return ['index' => ListLessonComments::route('/')];
    }
}
