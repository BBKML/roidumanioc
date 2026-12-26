<?php

namespace App\Filament\Resources\CommunityPosts;

use App\Enums\PostStatus;
use App\Filament\Resources\CommunityPosts\Pages\ListCommunityPosts;
use App\Filament\Resources\CommunityPosts\Pages\ViewCommunityPost;
use App\Filament\Resources\CommunityPosts\RelationManagers\RepliesRelationManager;
use App\Models\CommunityPost;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Questions de la communauté : masquer/réafficher, supprimer une question ou une réponse. */
class CommunityPostResource extends Resource
{
    protected static ?string $model = CommunityPost::class;

    protected static ?string $slug = 'communaute';

    protected static ?string $modelLabel = 'question';

    protected static ?string $pluralModelLabel = 'questions de la communauté';

    protected static ?string $navigationLabel = 'Communauté';

    protected static string|UnitEnum|null $navigationGroup = 'Contenu du site · Listes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 6;

    public static function getNavigationBadge(): ?string
    {
        $count = CommunityPost::where('status', PostStatus::Signale)->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Questions signalées';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->columns(3)->schema([
                TextEntry::make('author_name')->label('Auteur'),
                TextEntry::make('created_at')->label('Publiée le')->dateTime('d/m/Y à H:i'),
                TextEntry::make('status')->label('Statut')->badge(),
                TextEntry::make('body')->label('Question')->columnSpanFull()->prose(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('replies'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('body')->label('Question')->searchable()->limit(110)->wrap()
                    ->description(fn (CommunityPost $record): string => $record->author_name.' · '.$record->created_at->format('d/m/Y')),
                TextColumn::make('replies_count')->label('Réponses')->alignCenter()->sortable(),
                TextColumn::make('status')->label('Statut')->badge(),
            ])
            ->recordActions([
                ViewAction::make()->label('Ouvrir'),
                ActionGroup::make([
                    self::hideAction(),
                    self::showAction(),
                    self::deleteAction(),
                ]),
            ])
            ->emptyStateHeading('Aucune question')
            ->emptyStateIcon('heroicon-o-user-group');
    }

    public static function hideAction(): Action
    {
        return Action::make('hide')->label('Masquer')->icon('heroicon-m-eye-slash')->color('warning')
            ->visible(fn (CommunityPost $record): bool => $record->status !== PostStatus::Masque)
            ->action(function (CommunityPost $record): void {
                $record->update(['status' => PostStatus::Masque]);
                Notification::make()->success()->title('Question masquée')->send();
            });
    }

    public static function showAction(): Action
    {
        return Action::make('show')->label('Rendre visible')->icon('heroicon-m-eye')->color('success')
            ->visible(fn (CommunityPost $record): bool => $record->status !== PostStatus::Visible)
            ->action(function (CommunityPost $record): void {
                $record->update(['status' => PostStatus::Visible]);
                Notification::make()->success()->title('Question de nouveau visible')->send();
            });
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()->label('Supprimer')
            ->modalDescription('La question et toutes ses réponses sont supprimées définitivement.')
            ->using(function (CommunityPost $record): bool {
                $record->replies()->delete();

                return (bool) $record->delete();
            });
    }

    public static function getRelations(): array
    {
        return [RepliesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCommunityPosts::route('/'),
            'view' => ViewCommunityPost::route('/{record}'),
        ];
    }
}
