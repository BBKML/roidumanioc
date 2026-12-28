<?php

namespace App\Filament\Resources\Conversations;

use App\Filament\Espace\Pages\ConnectionRequestDetail;
use App\Filament\Resources\Conversations\Pages\ListConversations;
use App\Filament\Resources\Conversations\Pages\ViewConversation;
use App\Models\Conversation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Modération des conversations : toute conversation ayant au moins un message signalé par
 * ContactDetector (§16). LECTURE SEULE — l'admin ne peut jamais écrire à la place d'une
 * partie (Gate::before exclut `send`). Le texte est montré NON masqué (traçabilité).
 */
class ConversationResource extends Resource
{
    protected static ?string $model = Conversation::class;

    protected static ?string $slug = 'conversations';

    protected static ?string $modelLabel = 'conversation';

    protected static ?string $pluralModelLabel = 'conversations signalées';

    protected static ?string $navigationLabel = 'Conversations signalées';

    protected static string|UnitEnum|null $navigationGroup = 'Mise en relation';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static ?int $navigationSort = 9;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('messages', fn ($query) => $query->where('contains_flagged_content', true))
            ->withCount([
                'messages',
                'messages as flagged_count' => fn ($query) => $query->where('contains_flagged_content', true),
            ]);
    }

    /** Badge = signal faible : seulement au-delà du seuil (la liste, elle, montre tout signal). */
    public static function getNavigationBadge(): ?string
    {
        $count = Conversation::query()
            ->whereHas('messages', fn ($query) => $query->where('contains_flagged_content', true), '>=', Conversation::FLAG_THRESHOLD)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Conversations avec au moins '.Conversation::FLAG_THRESHOLD.' messages signalés';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Échange')
                ->columnSpan(1)
                ->schema([
                    TextEntry::make('product')->label('Produit')
                        ->state(fn (Conversation $record): string => $record->connectionRequest?->productLabel() ?? '—'),
                    TextEntry::make('connectionRequest.producerProfile.business_name')->label('Producteur')->placeholder('—'),
                    TextEntry::make('connectionRequest.buyerProfile.company_name')->label('Acheteur')->placeholder('—'),
                    TextEntry::make('connectionRequest.status')->label('Statut de la demande')->badge(),
                    TextEntry::make('flagged_count')->label('Messages signalés')
                        ->state(fn (Conversation $record): string => $record->flaggedMessagesCount().' / '.$record->messages()->count())
                        ->color(fn (Conversation $record): string => $record->needsModeration() ? 'danger' : 'warning'),
                ]),
            Section::make('Fil de discussion')
                ->description('Texte brut, non masqué — les parties voient les coordonnées masquées.')
                ->columnSpan(2)
                ->schema([
                    ViewEntry::make('messages')->hiddenLabel()->view('filament.conversation-thread'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['connectionRequest.producerProfile', 'connectionRequest.buyerProfile', 'connectionRequest.cropOffer', 'connectionRequest.buyerNeed']))
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('product')->label('Produit')->weight('bold')
                    ->state(fn (Conversation $record): string => $record->connectionRequest?->productLabel() ?? '—'),
                TextColumn::make('connectionRequest.producerProfile.business_name')->label('Producteur')->placeholder('—'),
                TextColumn::make('connectionRequest.buyerProfile.company_name')->label('Acheteur')->placeholder('—'),
                TextColumn::make('flagged_count')->label('Signalés')->sortable()->badge()
                    ->color(fn (int $state): string => $state >= Conversation::FLAG_THRESHOLD ? 'danger' : 'warning'),
                TextColumn::make('messages_count')->label('Messages')->sortable(),
                TextColumn::make('updated_at')->label('Dernière activité')->since()->sortable(),
            ])
            ->recordActions([
                ViewAction::make()->label('Lire'),
                Action::make('request')->label('Demande')->icon('heroicon-m-arrow-top-right-on-square')->color('gray')
                    ->url(fn (Conversation $record): string => ConnectionRequestDetail::getUrl(['connectionRequest' => $record->connection_request_id])),
            ])
            ->emptyStateHeading('Aucune conversation signalée')
            ->emptyStateDescription('Aucun message n\'a déclenché la détection de coordonnées.')
            ->emptyStateIcon('heroicon-o-flag');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListConversations::route('/'),
            'view' => ViewConversation::route('/{record}'),
        ];
    }
}
