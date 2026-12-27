<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Support\PhoneNumber;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

// Vérification e-mail non requise en v1 (cf. maquette). Pour l'activer :
// implements \Illuminate\Contracts\Auth\MustVerifyEmail + remettre 'verified' sur les routes.
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasAvatar
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable;

    /**
     * `role`/`status` sont volontairement ABSENTS de cette liste (contrairement à un
     * premier état de ce fichier) : ce sont les deux champs les plus sensibles du modèle
     * (élévation de privilège / réactivation d'un compte suspendu) et ne doivent jamais
     * pouvoir être définis par un simple `create()`/`fill()` alimenté par une requête,
     * même par erreur dans un futur refactor. Les deux seuls sites légitimes qui les
     * écrivent (`RegisteredUserController` ne les écrit jamais — défauts BDD ; création
     * manuelle par un admin dans `Admin\Members::createMember` ; création de compte Google
     * dans `Auth\GoogleController::resolveUser`) passent explicitement par `forceFill()`.
     */
    protected $fillable = [
        'name', 'email', 'password', 'password_changed_at',
        'phone', 'city', 'avatar_path',
        'provider', 'provider_id', 'joined_at',
    ];

    protected $hidden = [
        'password', 'remember_token', 'provider_id',
        'app_authentication_secret', 'app_authentication_recovery_codes',
    ];

    /**
     * Mêmes valeurs par défaut que la base (apprenant / actif). Sans elles, un compte tout
     * juste créé par `User::create()` avait `role`/`status` à null EN MÉMOIRE (hors de
     * `$fillable`, remplis par la base sans que le modèle le sache) : l'e-mail « nouveau
     * membre » (`$user->role->label()`) plantait alors en silence (try/catch) et l'admin
     * n'était jamais prévenu. Une valeur par défaut n'est pas une valeur reçue du client :
     * la règle « role/status jamais depuis une requête » tient toujours.
     */
    protected $attributes = [
        'role' => 'apprenant',
        'status' => 'actif',
        'delivery_strikes' => 0,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'joined_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'delivery_strikes' => 'integer',
            'password' => 'hashed',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
            'role' => UserRole::class,
            'status' => UserStatus::class,
        ];
    }

    /**
     * Numéro toujours stocké normalisé (chiffres uniquement) : sert d'identifiant
     * de connexion, doit donc être comparable indépendamment du formatage saisi.
     */
    protected function phone(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => PhoneNumber::normalize($value),
        );
    }

    /* ----------------------------------------------------------------
     |  Rôles
     |---------------------------------------------------------------- */

    /**
     * Accès aux panneaux Filament : back-office (`/admin`) = administrateur ET compte actif
     * (même règle que l’ancien middleware `admin`, EnsureUserIsAdmin) ; « Mon espace »
     * (`/mon-espace`) = tout compte actif.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->isAdmin() && $this->isActive(),
            // « Mon espace » : tout compte actif (apprenant, producteur, acheteur — et
            // l'administrateur, qui peut y consulter les écrans partagés en lecture seule).
            'espace' => $this->isActive(),
            default => false,
        };
    }

    /* ----------------------------------------------------------------
     |  Connexion en deux étapes (Filament, application d'authentification)
     |---------------------------------------------------------------- */

    /**
     * Proposée aux administrateurs dans « Mon compte » (jamais imposée). Le code est demandé
     * par la page de connexion de « Mon espace », la seule par laquelle un compte protégé
     * peut se connecter — la connexion Google et l'ancien formulaire le renvoient vers elle
     * (cf. `hasTwoFactorLogin()`).
     */
    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(#[\SensitiveParameter] ?string $secret): void
    {
        $this->app_authentication_secret = $secret;
        $this->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email ?: ($this->phone ?: $this->name);
    }

    /** @return array<string>|null */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    /** @param  array<string>|null  $codes */
    public function saveAppAuthenticationRecoveryCodes(#[\SensitiveParameter] ?array $codes): void
    {
        $this->app_authentication_recovery_codes = $codes;
        $this->save();
    }

    public function hasTwoFactorLogin(): bool
    {
        return filled($this->app_authentication_secret);
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->avatarUrl();
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isApprenant(): bool
    {
        return $this->role === UserRole::Apprenant;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Actif;
    }

    /* ----------------------------------------------------------------
     |  Relations
     |---------------------------------------------------------------- */

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** Inscriptions qui donnent accès AUJOURD'HUI : validées et non expirées. */
    public function validEnrollments(): HasMany
    {
        return $this->enrollments()->active();
    }

    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function marketplaceListings(): HasMany
    {
        return $this->hasMany(MarketplaceListing::class);
    }

    public function communityPosts(): HasMany
    {
        return $this->hasMany(CommunityPost::class);
    }

    /**
     * Profils optionnels et cumulables, superposés au rôle/statut existants
     * (un compte peut être apprenant + producteur + acheteur en même temps).
     */
    public function producerProfile(): HasOne
    {
        return $this->hasOne(ProducerProfile::class);
    }

    public function buyerProfile(): HasOne
    {
        return $this->hasOne(BuyerProfile::class);
    }

    /**
     * Favoris d'un acheteur sur des producteurs (§11 — tableau de bord acheteur). Ouvert à
     * tout utilisateur connecté (pas seulement un `buyerProfile` déjà créé) — favoriter en
     * parcourant /producteurs peut précéder l'activation de l'espace acheteur, cf.
     * FavoriteController. Table pivot simple (`favorites`) — pas de modèle Eloquent dédié.
     */
    public function favoriteProducers(): BelongsToMany
    {
        return $this->belongsToMany(ProducerProfile::class, 'favorites')->withTimestamps();
    }

    /* ----------------------------------------------------------------
     |  Helpers
     |---------------------------------------------------------------- */

    public function initials(): string
    {
        return collect(explode(' ', $this->name))
            ->filter()
            ->take(2)
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->implode('');
    }

    /** Photo de profil facultative (« Mon compte ») — null tant qu'elle n'a jamais été renseignée. */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? Storage::url($this->avatar_path) : null;
    }

    public function isEnrolledIn(Formation $formation): bool
    {
        return $this->validEnrollments()->where('formation_id', $formation->id)->exists();
    }

    public function isProducer(): bool
    {
        return $this->producerProfile !== null;
    }

    public function isBuyer(): bool
    {
        return $this->buyerProfile !== null;
    }

    /** Compte connecté uniquement via Google (aucun mot de passe choisi par l'utilisateur). */
    public function isOAuthOnly(): bool
    {
        return $this->provider === 'google' && is_null($this->password_changed_at);
    }

    /** Ce client peut-il choisir « paiement à la livraison » ? */
    public function canPayOnDelivery(): bool
    {
        return $this->isActive() && (int) $this->delivery_strikes < 2;
    }

    public function openDeliveryOrdersCount(): int
    {
        return $this->orders()
            ->where('payment_mode', 'on_delivery')
            ->whereIn('status', ['validee', 'expediee'])
            ->count();
    }

    public function scopeActiveAdmins(Builder $query): Builder
    {
        return $query->where('role', UserRole::Admin)->where('status', UserStatus::Actif);
    }

    /**
     * E-mails des admins actifs, en copie de certaines notifications déjà envoyées à une autre
     * adresse (contact, prospects de campagne) — l'admin ne doit rater aucun message même quand
     * il part vers une boîte partagée. `$except` évite un doublon To/Cc sur la même adresse.
     */
    public static function activeAdminEmails(?string $except = null): array
    {
        return static::query()->activeAdmins()
            ->whereNotNull('email')
            ->pluck('email')
            ->reject(fn ($email) => $except && strcasecmp($email, $except) === 0)
            ->values()
            ->all();
    }

    /**
     * Vrai si retirer/suspendre ce compte laisserait le royaume sans administrateur.
     *
     * `$lockForUpdate` : à passer à `true` dans une `DB::transaction()` avant d'écrire —
     * sans verrou, deux suspensions croisées quasi simultanées entre les 2 seuls admins
     * actifs peuvent chacune lire "il en reste un autre" avant que l'autre n'écrive, et
     * aboutir toutes les deux à zéro administrateur actif (race TOCTOU). Le verrou porte
     * volontairement sur TOUS les admins actifs (soi-même inclus), pas seulement les
     * autres : verrouiller uniquement "les autres" ferait porter les deux transactions
     * concurrentes sur des lignes disjointes (l'une verrouille A, l'autre verrouille B) et
     * ne les sérialiserait jamais l'une contre l'autre.
     */
    public function isLastActiveAdmin(bool $lockForUpdate = false): bool
    {
        if (! $this->isAdmin() || ! $this->isActive()) {
            return false;
        }

        $query = static::query()->activeAdmins();

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->pluck('id')->reject(fn ($id) => $id === $this->id)->isEmpty();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'role', 'status', 'provider'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('user');
    }

    public function hasPendingPaymentFor(Formation $formation): bool
    {
        return $this->enrollments()
            ->where('formation_id', $formation->id)
            ->where('status', EnrollmentStatus::Paiement)
            ->exists();
    }
}
