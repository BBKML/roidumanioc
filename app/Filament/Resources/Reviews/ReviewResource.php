<?php

namespace App\Filament\Resources\Reviews;

use App\Enums\ReviewDirection;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Models\Review;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Modération des évaluations. Un avis est IMMUABLE (jamais édité, jamais supprimé) — l'admin
 * peut seulement le masquer de l'affichage public et des moyennes, motif obligatoire et
 * journalisé, puis le réafficher.
 *
 * `canCreate()` doit rester false : `Gate::before` exclut explicitement `create` sur
 * Review::class du contournement admin (un admin n'est jamais partie à une collaboration).
 */
class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static ?string $slug = 'avis';

    protected static ?string $modelLabel = 'avis';

    protected static ?string $pluralModelLabel = 'avis';

    protected static ?string $navigationLabel = 'Avis';

    protected static string|UnitEnum|null $navigationGroup = 'Mise en relation';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?int $navigationSort = 8;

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

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['rater', 'ratee', 'collaboration', 'cropOrder']))
            ->defaultSort('created_at', 'desc')
            ->recordClasses(fn (Review $record): ?string => $record->isHidden() ? 'rdm-row-muted' : null)
            ->columns([
                TextColumn::make('subject')->label('Échange')->weight('bold')
                    ->state(fn (Review $record): string => $record->subjectProductLabel())
                    ->description(fn (Review $record): string => $record->crop_order_id ? 'Commande produit' : 'Collaboration'),
                TextColumn::make('rater.name')->label('Auteur')->searchable()
                    ->description(fn (Review $record): string => '→ '.($record->ratee?->name ?? '—')),
                TextColumn::make('direction')->label('Sens')->badge()->color('gray')
                    ->formatStateUsing(fn (ReviewDirection $state): string => $state === ReviewDirection::AcheteurVersProducteur ? 'Acheteur → producteur' : 'Producteur → acheteur'),
                TextColumn::make('rating')->label('Note')->sortable()
                    ->formatStateUsing(fn (int $state): string => str_repeat('★', $state).str_repeat('☆', 5 - $state))
                    ->color(fn (int $state): string => $state >= 4 ? 'success' : ($state >= 3 ? 'warning' : 'danger')),
                TextColumn::make('comment')->label('Commentaire')->limit(70)->tooltip(fn (Review $record): ?string => $record->comment)->placeholder('—')->wrap(),
                TextColumn::make('hidden_at')->label('Visibilité')->badge()
                    ->state(fn (Review $record): string => $record->isHidden() ? 'Masqué' : 'Visible')
                    ->color(fn (Review $record): string => $record->isHidden() ? 'danger' : 'success')
                    ->tooltip(fn (Review $record): ?string => $record->hidden_reason),
                TextColumn::make('created_at')->label('Déposé le')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('direction')->label('Sens')->options([
                    ReviewDirection::AcheteurVersProducteur->value => 'Acheteur → producteur',
                    ReviewDirection::ProducteurVersAcheteur->value => 'Producteur → acheteur',
                ]),
                SelectFilter::make('rating')->label('Note')->options([1 => '1 ★', 2 => '2 ★', 3 => '3 ★', 4 => '4 ★', 5 => '5 ★']),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('subject')->label('Voir l\'échange')->icon('heroicon-m-arrow-top-right-on-square')
                        ->url(fn (Review $record): string => $record->subjectUrl()),
                    Action::make('hide')->label('Masquer')->icon('heroicon-m-eye-slash')->color('danger')
                        ->visible(fn (Review $record): bool => ! $record->isHidden())
                        ->modalHeading('Masquer cet avis')
                        ->modalDescription('L\'avis reste en base, intact, mais disparaît du site public et des moyennes.')
                        ->schema([
                            Textarea::make('reason')->label('Motif (journalisé)')->required()->maxLength(500)->rows(3),
                        ])
                        ->action(function (Review $record, array $data): void {
                            $record->hide(auth()->user(), $data['reason'])
                                ? Notification::make()->success()->title('Avis masqué')->send()
                                : Notification::make()->warning()->title('Cet avis était déjà masqué.')->send();
                        }),
                    Action::make('unhide')->label('Réafficher')->icon('heroicon-m-eye')->color('success')
                        ->visible(fn (Review $record): bool => $record->isHidden())
                        ->requiresConfirmation()
                        ->action(function (Review $record): void {
                            $record->unhide();
                            Notification::make()->success()->title('Avis réaffiché')->send();
                        }),
                ]),
            ])
            ->emptyStateHeading('Aucun avis')
            ->emptyStateIcon('heroicon-o-star');
    }

    public static function getPages(): array
    {
        return ['index' => ListReviews::route('/')];
    }
}
