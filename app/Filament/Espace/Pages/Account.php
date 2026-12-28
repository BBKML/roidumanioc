<?php

namespace App\Filament\Espace\Pages;

use App\Filament\Espace\Support\EspacePage;
use App\Models\User;
use App\Support\PhoneNumber;
use App\Support\Uploads;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\Contracts\MultiFactorAuthenticationProvider;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Mon compte (`/mon-espace/compte`) : identité (e-mail OU téléphone, au moins l'un des
 * deux — même règle qu'à l'inscription), photo, mot de passe, suppression du compte.
 * `role`/`status` ne sont jamais modifiables ici. Le téléphone est toujours enregistré
 * normalisé (`PhoneNumber::normalize()`), et l'unicité est vérifiée sur cette valeur.
 */
class Account extends EspacePage
{
    protected static ?string $slug = 'compte';

    protected static ?string $title = 'Mon compte';

    protected static ?string $navigationLabel = 'Mon compte';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-circle';

    protected static string|UnitEnum|null $navigationGroup = 'Compte';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.espace.pages.account';

    /** @var array<string, mixed>|null */
    public ?array $profileData = [];

    /** @var array<string, mixed>|null */
    public ?array $passwordData = [];

    /**
     * Aussi servie dans le back-office (/admin/compte) : là, on y accède par le menu
     * utilisateur, pas par la barre latérale (le groupe « Compte » n'y existe pas).
     */
    public static function shouldRegisterNavigation(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'espace';
    }

    public function mount(): void
    {
        $user = Auth::user();

        $this->profileForm->fill([
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'city' => $user->city,
            'avatar_path' => $user->avatar_path,
        ]);

        $this->passwordForm->fill();
    }

    public function getSubheading(): ?string
    {
        return 'Vos informations, votre mot de passe et votre session.';
    }

    public function profileForm(Schema $schema): Schema
    {
        $userId = Auth::id();

        return $schema
            ->statePath('profileData')
            ->components([
                Section::make('Identité')
                    ->description('Renseignez au moins un e-mail ou un téléphone — les deux servent d\'identifiant de connexion.')
                    ->aside()
                    ->schema([
                        FileUpload::make('avatar_path')
                            ->label('Photo de profil')
                            ->image()->acceptedFileTypes(Uploads::IMAGE_TYPES)
                            ->avatar()
                            ->imageEditor()
                            ->disk('public')
                            ->directory('avatars')
                            ->maxSize(4096),
                        TextInput::make('name')
                            ->label('Nom complet')
                            ->required()
                            ->maxLength(120),
                        Grid::make(['default' => 1, 'sm' => 2])->schema([
                            TextInput::make('email')
                                ->label('E-mail')
                                ->email()
                                ->maxLength(180)
                                ->requiredWithout('phone')
                                ->rule(fn () => function (string $attribute, $value, \Closure $fail) use ($userId): void {
                                    if (filled($value) && User::whereRaw('LOWER(email) = ?', [mb_strtolower(trim($value))])->whereKeyNot($userId)->exists()) {
                                        $fail('Cette adresse e-mail est déjà utilisée.');
                                    }
                                })
                                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? mb_strtolower(trim($state)) : null),
                            TextInput::make('phone')
                                ->label('Téléphone')
                                ->tel()
                                ->maxLength(20)
                                ->requiredWithout('email')
                                ->rule(fn () => function (string $attribute, $value, \Closure $fail) use ($userId): void {
                                    $normalized = PhoneNumber::normalize($value);
                                    if ($normalized !== null && User::where('phone', $normalized)->whereKeyNot($userId)->exists()) {
                                        $fail('Ce numéro de téléphone est déjà utilisé.');
                                    }
                                })
                                ->dehydrateStateUsing(fn (?string $state): ?string => PhoneNumber::normalize($state)),
                        ]),
                        TextInput::make('city')
                            ->label('Ville')
                            ->maxLength(120),
                        Text::make('Compte lié à Google.')
                            ->visible(fn (): bool => Auth::user()->provider === 'google'),
                    ]),
            ]);
    }

    public function passwordForm(Schema $schema): Schema
    {
        $oauthOnly = Auth::user()->isOAuthOnly();

        return $schema
            ->statePath('passwordData')
            ->components([
                Section::make('Sécurité')
                    ->description($oauthOnly
                        ? 'Définissez un mot de passe pour aussi pouvoir vous connecter sans Google.'
                        : 'Changer de mot de passe déconnecte vos autres appareils.')
                    ->aside()
                    ->schema([
                        TextInput::make('current_password')
                            ->label('Mot de passe actuel')
                            ->password()
                            ->revealable()
                            ->autocomplete('current-password')
                            ->required()
                            ->currentPassword()
                            ->hidden($oauthOnly),
                        Grid::make(['default' => 1, 'sm' => 2])->schema([
                            TextInput::make('password')
                                ->label('Nouveau mot de passe')
                                ->password()
                                ->revealable()
                                ->autocomplete('new-password')
                                ->rule(Password::defaults())
                                ->required()
                                ->same('password_confirmation'),
                            TextInput::make('password_confirmation')
                                ->label('Confirmer')
                                ->password()
                                ->revealable()
                                ->autocomplete('new-password')
                                ->required(),
                        ]),
                    ]),
            ]);
    }

    /**
     * Connexion en deux étapes — proposée aux administrateurs seulement (le compte qui
     * confirme les paiements et gère les membres), jamais imposée. Activer / désactiver /
     * nouveaux codes de secours = les actions de Filament (code vérifié avant activation).
     */
    public function twoFactorForm(Schema $schema): Schema
    {
        $user = Auth::user();

        if (! $user->isAdmin() || ! Filament::hasMultiFactorAuthentication()) {
            return $schema->components([]);
        }

        return $schema->components([
            Section::make('Connexion en deux étapes')
                ->description('Après le mot de passe, la connexion demande un code à 6 chiffres affiché par une application de votre téléphone (Google Authenticator, Microsoft Authenticator…). Même si quelqu\'un découvre votre mot de passe, il ne peut pas entrer dans l\'administration. Gardez les codes de secours en lieu sûr : ils remplacent le téléphone s\'il est perdu.')
                ->aside()
                ->schema(collect(Filament::getMultiFactorAuthenticationProviders())
                    ->map(fn (MultiFactorAuthenticationProvider $provider): Group => Group::make($provider->getManagementSchemaComponents())
                        ->statePath($provider->getId()))
                    ->values()
                    ->all()),
        ]);
    }

    public function saveProfile(): void
    {
        $user = Auth::user();
        $data = $this->profileForm->getState();
        $oldAvatar = $user->avatar_path;

        // E-mail modifié → re-vérification (un compte Google reste vérifié).
        if (($data['email'] ?? null) !== $user->email) {
            $user->email_verified_at = $user->provider === 'google' ? now() : null;
        }

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'city' => filled($data['city'] ?? null) ? $data['city'] : null,
            'avatar_path' => $data['avatar_path'] ?: null,
        ])->save();

        // Ancienne photo remplacée ou retirée : jamais gardée orpheline sur le disque.
        if ($oldAvatar && $oldAvatar !== $user->avatar_path) {
            Storage::disk('public')->delete($oldAvatar);
        }

        Notification::make()->title('Informations enregistrées.')->success()->send();
    }

    public function savePassword(): void
    {
        $user = Auth::user();

        // Le mot de passe actuel est vérifié ici : pas d'essais en rafale depuis une session
        // laissée ouverte.
        $key = 'account-password:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'passwordData.current_password' => 'Trop de tentatives — réessayez dans une minute.',
            ]);
        }
        RateLimiter::hit($key, 60);

        $data = $this->passwordForm->getState();

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'password_changed_at' => now(),
        ])->save();

        // Invalide les autres sessions du même compte (best effort).
        try {
            Auth::logoutOtherDevices($data['password']);
        } catch (\Throwable $e) {
            report($e);
        }

        $this->passwordForm->fill();

        Notification::make()->title('Mot de passe mis à jour.')->success()->send();
    }

    public function deleteAccountAction(): Action
    {
        $user = Auth::user();

        return Action::make('deleteAccount')
            ->label('Supprimer définitivement mon compte')
            ->icon('heroicon-m-trash')
            ->color('danger')
            ->hidden(fn (): bool => Auth::user()->isLastActiveAdmin())
            ->requiresConfirmation()
            ->modalHeading('Supprimer définitivement votre compte ?')
            ->modalDescription('Vos accès aux formations et votre historique seront perdus. Cette action est irréversible.')
            ->modalSubmitActionLabel('Supprimer mon compte')
            ->schema($user->isOAuthOnly() ? [] : [
                TextInput::make('password')
                    ->label('Confirmez avec votre mot de passe')
                    ->password()
                    ->revealable()
                    ->autocomplete('current-password')
                    ->required()
                    ->currentPassword(),
            ])
            ->action(function () {
                $user = Auth::user();

                abort_if($user->isLastActiveAdmin(), 403, 'Impossible de supprimer le dernier administrateur.');

                Auth::logout();
                $user->delete();

                session()->invalidate();
                session()->regenerateToken();

                return redirect()->route('home');
            });
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();

        return [
            'user' => $user,
            'summary' => $user->isAdmin() ? null : [
                'formations' => $user->validEnrollments()->count(),
                'orders' => $user->orders()->count(),
                'payments' => $user->payments()->count(),
            ],
            'producerProfile' => $user->producerProfile,
            'buyerProfile' => $user->buyerProfile,
        ];
    }
}
