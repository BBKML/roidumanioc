<?php

namespace App\Filament\Resources\Formations\RelationManagers;

use App\Actions\Admin\GrantFormationAccess;
use App\Actions\Admin\ManageMember;
use App\Enums\EnrollmentAccess;
use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\Enrollment;
use App\Models\Formation;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Apprenants d'une formation + accès MANUEL façon systeme.io : « ajouter un élève » (membre
 * existant ou nouveau compte créé à la volée par nom + e-mail ou téléphone), type d'accès
 * (progressif / complet / partiel), fin d'accès, « renvoyer l'accès », retirer / rendre.
 * Toute la règle vit dans `App\Actions\Admin\GrantFormationAccess` ; chaque geste est
 * journalisé. Le parcours normal (paiement déclaré puis vérifié) reste celui de l'écran
 * Paiements.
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
                TextColumn::make('access_type')->label('Accès')->badge()
                    ->description(fn (Enrollment $record): ?string => $record->access_type === EnrollmentAccess::Partiel
                        ? count($record->module_ids ?? []).' module(s)'
                        : null),
                TextColumn::make('progress')->label('Progression')
                    ->state(fn (Enrollment $record): string => $record->user ? $formation->progressFor($record->user)['pct'].' %' : '—'),
                TextColumn::make('enrolled_at')->label('Accès depuis le')->date('d/m/Y')->sortable()->placeholder('—'),
                TextColumn::make('expires_at')->label('Fin d\'accès')->date('d/m/Y')->sortable()
                    ->placeholder('Illimité')
                    ->color(fn (Enrollment $record): ?string => $record->hasExpired() ? 'danger' : null)
                    ->description(fn (Enrollment $record): ?string => $record->hasExpired() ? 'Expiré' : null),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(EnrollmentStatus::class),
                SelectFilter::make('access_type')->label('Type d\'accès')->options(EnrollmentAccess::class),
            ])
            ->headerActions([
                Action::make('grantAccess')
                    ->label('Ajouter un élève')
                    ->icon('heroicon-m-user-plus')
                    ->modalHeading('Ajouter un élève')
                    ->modalDescription('L\'élève peut suivre la formation immédiatement, sans paiement à vérifier. Il est prévenu dans son espace, et par e-mail s\'il en a un.')
                    ->modalSubmitActionLabel('Donner l\'accès')
                    ->schema(fn (): array => [
                        ToggleButtons::make('mode')->label('Élève')
                            ->options(['existing' => 'Membre existant', 'new' => 'Nouveau membre'])
                            ->icons(['existing' => 'heroicon-m-magnifying-glass', 'new' => 'heroicon-m-user-plus'])
                            ->default('existing')->inline()->live()->required(),
                        Select::make('user_id')->label('Membre')->searchable()
                            ->visible(fn (Get $get): bool => $get('mode') === 'existing')
                            ->required(fn (Get $get): bool => $get('mode') === 'existing')
                            ->getSearchResultsUsing(fn (string $search): array => User::query()
                                ->where(fn (Builder $q) => $q->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%")
                                    ->when(preg_replace('/\D/', '', $search) !== '', fn (Builder $q) => $q->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $search).'%')))
                                ->orderBy('name')->limit(20)->get()
                                ->mapWithKeys(fn (User $u) => [$u->id => $u->name.' — '.($u->email ?: $u->phone)])
                                ->all())
                            ->getOptionLabelUsing(fn ($value): ?string => User::find($value)?->name),
                        Grid::make(['default' => 1, 'sm' => 2])
                            ->visible(fn (Get $get): bool => $get('mode') === 'new')
                            ->schema([
                                TextInput::make('name')->label('Nom complet')->maxLength(120)
                                    ->required(fn (Get $get): bool => $get('mode') === 'new')
                                    ->columnSpanFull(),
                                TextInput::make('email')->label('E-mail')->email()->maxLength(180),
                                TextInput::make('phone')->label('Téléphone')->tel()->maxLength(20)
                                    ->helperText('E-mail ou téléphone : au moins l\'un des deux.'),
                            ]),
                        ...$this->accessFields($formation, defaultExpiry: true),
                        Toggle::make('notify')->label('Envoyer l\'accès à l\'élève')->default(true)
                            ->helperText('Dans sa cloche, et par e-mail s\'il en a un (avec son mot de passe temporaire si le compte vient d\'être créé).'),
                    ])
                    ->action(function (array $data, Action $action) use ($formation): void {
                        $password = null;

                        if ($data['mode'] === 'new') {
                            try {
                                $created = ManageMember::create([
                                    'name' => $data['name'] ?? '',
                                    'email' => $data['email'] ?? null,
                                    'phone' => $data['phone'] ?? null,
                                    'role' => UserRole::Apprenant->value,
                                ], sendWelcome: false);
                            } catch (ValidationException $e) {
                                Notification::make()->danger()->title('Impossible de créer le compte')
                                    ->body(collect($e->errors())->flatten()->first())->send();
                                $action->halt();

                                return;
                            }

                            $user = $created['user'];
                            $password = $created['password'];
                        } else {
                            $user = User::findOrFail($data['user_id']);

                            $existing = $formation->enrollments()->where('user_id', $user->id)->first();
                            if ($existing?->isActive()) {
                                Notification::make()->warning()
                                    ->title($user->name.' a déjà accès à cette formation.')
                                    ->body('Utilisez « Modifier l\'accès » sur sa ligne pour changer le type d\'accès ou la date de fin.')
                                    ->send();
                                $action->halt();

                                return;
                            }
                        }

                        $result = GrantFormationAccess::grant(
                            formation: $formation,
                            user: $user,
                            access: EnrollmentAccess::from($this->accessValue($data['access_type'])),
                            moduleIds: $data['module_ids'] ?? null,
                            expiresAt: $this->expiry($data['expires_at'] ?? null),
                            admin: auth()->user(),
                            notify: (bool) ($data['notify'] ?? true),
                            password: $password,
                        );

                        $this->confirmGranted($user, $result['mailed'], $password);
                    }),
            ])
            ->recordActions([
                Action::make('editAccess')
                    ->label('Modifier l\'accès')
                    ->icon('heroicon-m-adjustments-horizontal')
                    ->visible(fn (Enrollment $record): bool => $record->status === EnrollmentStatus::Validee)
                    ->modalHeading(fn (Enrollment $record): string => 'Accès de '.$record->user?->name)
                    ->fillForm(fn (Enrollment $record): array => [
                        'access_type' => $record->access_type->value,
                        'module_ids' => $record->module_ids ?? [],
                        'expires_at' => $record->expires_at?->toDateString(),
                    ])
                    ->schema(fn (): array => $this->accessFields($formation, defaultExpiry: false))
                    ->action(function (Enrollment $record, array $data) use ($formation): void {
                        GrantFormationAccess::grant(
                            formation: $formation,
                            user: $record->user,
                            access: EnrollmentAccess::from($this->accessValue($data['access_type'])),
                            moduleIds: $data['module_ids'] ?? null,
                            expiresAt: $this->expiry($data['expires_at'] ?? null),
                            admin: auth()->user(),
                            notify: false,
                        );

                        Notification::make()->success()->title('Accès mis à jour')->send();
                    }),
                Action::make('resendAccess')
                    ->label('Renvoyer l\'accès')
                    ->icon('heroicon-m-paper-airplane')
                    ->visible(fn (Enrollment $record): bool => $record->isActive())
                    ->modalHeading(fn (Enrollment $record): string => 'Renvoyer l\'accès à '.$record->user?->name)
                    ->modalDescription(fn (Enrollment $record): string => filled($record->user?->email)
                        ? 'L\'élève reçoit à nouveau le lien de la formation par e-mail ('.$record->user->email.') et dans sa cloche.'
                        : 'Cet élève n\'a pas d\'e-mail : il est prévenu dans sa cloche. Générez un mot de passe temporaire si vous devez lui transmettre ses identifiants (WhatsApp, téléphone).')
                    ->modalSubmitActionLabel('Renvoyer')
                    ->schema([
                        Toggle::make('new_password')->label('Générer un nouveau mot de passe temporaire')
                            ->helperText('Pour un élève qui a oublié son mot de passe. L\'ancien ne fonctionnera plus.'),
                    ])
                    ->action(function (Enrollment $record, array $data): void {
                        $password = null;

                        if ($data['new_password'] ?? false) {
                            $reset = ManageMember::resetPassword($record->user_id, auth()->user(), sendMail: false);
                            if (! $reset['ok']) {
                                Notification::make()->danger()->title($reset['message'])->send();

                                return;
                            }
                            $password = $reset['password'];
                        }

                        $mailed = GrantFormationAccess::resend($record, auth()->user(), $password);

                        $this->confirmGranted($record->user, $mailed, $password, resent: true);
                    }),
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
            ->emptyStateDescription('Les élèves apparaissent ici dès que leur paiement est confirmé — ou ajoutez-en un à la main.')
            ->emptyStateIcon('heroicon-o-users');
    }

    /**
     * Type d'accès, modules (accès partiel) et fin d'accès — mêmes champs pour « Ajouter un
     * élève » et « Modifier l'accès ».
     *
     * @return array<int, Component>
     */
    private function accessFields(Formation $formation, bool $defaultExpiry): array
    {
        $modules = $formation->modules()->where('is_active', true)->pluck('title', 'id')->all();

        return [
            Radio::make('access_type')->label('Type d\'accès')
                ->options(EnrollmentAccess::class)
                ->default(EnrollmentAccess::Progressif->value)
                ->live()->required(),
            CheckboxList::make('module_ids')->label('Modules ouverts')
                ->options($modules)
                ->columns(2)->bulkToggleable()
                ->visible(fn (Get $get): bool => $this->accessValue($get('access_type')) === EnrollmentAccess::Partiel->value)
                ->required(fn (Get $get): bool => $this->accessValue($get('access_type')) === EnrollmentAccess::Partiel->value)
                ->helperText($modules === [] ? 'Cette formation n\'a encore aucun module actif.' : null),
            DatePicker::make('expires_at')->label('Fin d\'accès')
                ->native(false)->displayFormat('d/m/Y')->minDate(today())
                ->placeholder('Accès à vie')
                ->default($defaultExpiry ? $formation->accessExpiry(now())?->toDateString() : null)
                ->helperText($formation->access_days
                    ? 'Par défaut : la durée d\'accès de la formation ('.$formation->access_days.' jours). Videz le champ pour un accès à vie.'
                    : 'Vide = accès à vie.'),
        ];
    }

    private function accessValue(mixed $value): ?string
    {
        return $value instanceof EnrollmentAccess ? $value->value : $value;
    }

    /** Fin d'accès choisie = jusqu'à la fin de ce jour-là. */
    private function expiry(mixed $date): ?Carbon
    {
        return filled($date) ? Carbon::parse($date)->endOfDay() : null;
    }

    /** Confirmation à l'admin ; le mot de passe temporaire n'est montré qu'une fois. */
    private function confirmGranted(User $user, bool $mailed, ?string $password, bool $resent = false): void
    {
        $title = ($resent ? 'Accès renvoyé à ' : 'Accès accordé à ').$user->name;
        $sentBy = $mailed ? 'Envoyé par e-mail à '.$user->email.' et dans son espace.' : 'Prévenu dans son espace (pas d\'e-mail envoyé).';

        if ($password === null) {
            Notification::make()->success()->title($title)->body($sentBy)->send();

            return;
        }

        Notification::make()->success()->persistent()
            ->title($title)
            ->body($sentBy.' Identifiant : '.($user->email ?: $user->phone).' — mot de passe temporaire : '.$password.' (affiché une seule fois, à transmettre à l\'élève s\'il n\'a pas reçu l\'e-mail).')
            ->send();
    }
}
