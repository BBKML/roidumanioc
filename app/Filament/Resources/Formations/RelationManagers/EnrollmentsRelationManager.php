<?php

namespace App\Filament\Resources\Formations\RelationManagers;

use App\Enums\EnrollmentStatus;
use App\Filament\Resources\Users\UserResource;
use App\Models\Enrollment;
use App\Models\Formation;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Apprenants d'une formation + accès MANUEL (systeme.io : « ajouter / retirer un élève ») —
 * pour un paiement en espèces, un partenaire, une invitation. Chaque geste est journalisé.
 * Le parcours normal (paiement déclaré puis vérifié) reste celui de l'écran Paiements.
 */
class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    protected static ?string $title = 'Apprenants';

    protected static ?string $modelLabel = 'inscription';

    public function table(Table $table): Table
    {
        /** @var Formation $formation */
        $formation = $this->getOwnerRecord();

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label('Apprenant')->searchable()->weight('bold')
                    ->description(fn (Enrollment $record): ?string => $record->user?->email ?: $record->user?->phone)
                    ->url(fn (Enrollment $record): ?string => $record->user ? UserResource::getUrl('view', ['record' => $record->user]) : null),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('progress')->label('Progression')
                    ->state(fn (Enrollment $record): string => $record->user ? $formation->progressFor($record->user)['pct'].' %' : '—'),
                TextColumn::make('enrolled_at')->label('Accès depuis le')->date('d/m/Y')->sortable()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(EnrollmentStatus::class),
            ])
            ->headerActions([
                Action::make('grantAccess')
                    ->label('Donner l\'accès')
                    ->icon('heroicon-m-user-plus')
                    ->modalDescription('L\'apprenant peut suivre la formation immédiatement, sans paiement à vérifier.')
                    ->schema([
                        Select::make('user_id')->label('Membre')->required()->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => User::query()
                                ->where(fn (Builder $q) => $q->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%")
                                    ->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $search).'%'))
                                ->orderBy('name')->limit(20)->get()
                                ->mapWithKeys(fn (User $u) => [$u->id => $u->name.' — '.($u->email ?: $u->phone)])
                                ->all())
                            ->getOptionLabelUsing(fn ($value): ?string => User::find($value)?->name),
                    ])
                    ->action(function (array $data) use ($formation): void {
                        $user = User::findOrFail($data['user_id']);
                        $enrollment = Enrollment::firstOrNew(['user_id' => $user->id, 'formation_id' => $formation->id]);

                        if ($enrollment->exists && $enrollment->status === EnrollmentStatus::Validee) {
                            Notification::make()->warning()->title($user->name.' a déjà accès à cette formation.')->send();

                            return;
                        }

                        $enrollment->forceFill(['status' => EnrollmentStatus::Validee, 'enrolled_at' => now()])->save();

                        activity('enrollment')->causedBy(auth()->user())->performedOn($enrollment)
                            ->withProperties(['formation' => $formation->title, 'user' => $user->name])
                            ->log('Accès manuel accordé');

                        Notification::make()->success()->title('Accès accordé à '.$user->name)->send();
                    }),
            ])
            ->recordActions([
                Action::make('revokeAccess')
                    ->label('Retirer l\'accès')
                    ->icon('heroicon-m-user-minus')
                    ->color('danger')
                    ->visible(fn (Enrollment $record): bool => $record->status === EnrollmentStatus::Validee)
                    ->requiresConfirmation()
                    ->modalDescription('L\'apprenant ne pourra plus ouvrir les leçons. Sa progression est conservée si vous lui rendez l\'accès.')
                    ->action(function (Enrollment $record) use ($formation): void {
                        $record->forceFill(['status' => EnrollmentStatus::Refuse])->save();

                        activity('enrollment')->causedBy(auth()->user())->performedOn($record)
                            ->withProperties(['formation' => $formation->title, 'user' => $record->user?->name])
                            ->log('Accès retiré');

                        Notification::make()->success()->title('Accès retiré')->send();
                    }),
                Action::make('restoreAccess')
                    ->label('Rendre l\'accès')
                    ->icon('heroicon-m-arrow-uturn-left')
                    ->color('success')
                    ->visible(fn (Enrollment $record): bool => $record->status === EnrollmentStatus::Refuse)
                    ->requiresConfirmation()
                    ->action(function (Enrollment $record) use ($formation): void {
                        $record->forceFill(['status' => EnrollmentStatus::Validee, 'enrolled_at' => $record->enrolled_at ?? now()])->save();

                        activity('enrollment')->causedBy(auth()->user())->performedOn($record)
                            ->withProperties(['formation' => $formation->title, 'user' => $record->user?->name])
                            ->log('Accès rendu');

                        Notification::make()->success()->title('Accès rendu')->send();
                    }),
            ])
            ->emptyStateHeading('Aucun apprenant pour l\'instant')
            ->emptyStateIcon('heroicon-o-users');
    }
}
