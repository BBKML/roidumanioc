<?php

namespace App\Filament\Resources\NewsletterSubscribers;

use App\Filament\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Models\NewsletterSubscriber;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Abonnés à l'infolettre du pied de page : (dés)inscription, ajout manuel, export CSV. */
class NewsletterSubscriberResource extends Resource
{
    protected static ?string $model = NewsletterSubscriber::class;

    protected static ?string $slug = 'infolettre';

    protected static ?string $modelLabel = 'abonné';

    protected static ?string $pluralModelLabel = 'abonnés à l\'infolettre';

    protected static ?string $navigationLabel = 'Infolettre';

    protected static string|UnitEnum|null $navigationGroup = 'Gestion';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelopeOpen;

    protected static ?int $navigationSort = 2;

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->paginated([30, 60, 100])
            ->columns([
                TextColumn::make('email')->label('E-mail')->searchable()->copyable()->weight('bold'),
                TextColumn::make('source')->label('Source')->badge()->color('gray')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'admin' => 'Ajout manuel',
                        'footer', null => 'Pied de page',
                        default => $state,
                    }),
                TextColumn::make('created_at')->label('Inscrit le')->date('d/m/Y')->sortable(),
                TextColumn::make('unsubscribed_at')->label('Statut')->badge()
                    ->state(fn (NewsletterSubscriber $record): string => $record->isActive() ? 'Abonné' : 'Désinscrit')
                    ->color(fn (NewsletterSubscriber $record): string => $record->isActive() ? 'success' : 'gray'),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('unsubscribe')->label('Désinscrire')->icon('heroicon-m-bell-slash')
                        ->visible(fn (NewsletterSubscriber $record): bool => $record->isActive())
                        ->action(function (NewsletterSubscriber $record): void {
                            $record->unsubscribe();
                            Notification::make()->success()->title('Abonné désinscrit')->send();
                        }),
                    Action::make('resubscribe')->label('Réinscrire')->icon('heroicon-m-bell')
                        ->visible(fn (NewsletterSubscriber $record): bool => ! $record->isActive())
                        ->action(function (NewsletterSubscriber $record): void {
                            $record->resubscribe();
                            Notification::make()->success()->title('Abonné réinscrit')->send();
                        }),
                    DeleteAction::make()->label('Supprimer'),
                ]),
            ])
            ->emptyStateHeading('Aucun abonné')
            ->emptyStateIcon('heroicon-o-envelope-open');
    }

    public static function getPages(): array
    {
        return ['index' => ListNewsletterSubscribers::route('/')];
    }
}
