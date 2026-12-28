<?php

namespace App\Models;

use App\Enums\EnrollmentAccess;
use App\Enums\EnrollmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Enrollment extends Model
{
    protected $fillable = [
        'user_id', 'formation_id', 'status', 'enrolled_at',
        'access_type', 'module_ids', 'expires_at',
    ];

    protected $attributes = [
        'access_type' => 'progressif',
    ];

    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'access_type' => EnrollmentAccess::class,
            'module_ids' => 'array',
            'enrolled_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Accès réellement ouvert : validé ET pas expiré. Seule définition de « a accès » —
     * `User::validEnrollments()`/`isEnrolledIn()`, `Curriculum`, la commande des leçons
     * programmées s'appuient dessus.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', EnrollmentStatus::Validee)
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isActive(): bool
    {
        return $this->status === EnrollmentStatus::Validee && ! $this->hasExpired();
    }

    /** Date de fin d'accès dépassée (quel que soit le statut). */
    public function hasExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** Accès validé puis arrivé à échéance : à renouveler. */
    public function isExpired(): bool
    {
        return $this->status === EnrollmentStatus::Validee && $this->hasExpired();
    }

    /**
     * Ouvre l'accès selon les règles d'un achat normal (paiement confirmé) : accès
     * « progressif » à tout le programme, fin d'accès = `access_days` jours après aujourd'hui.
     *
     * `enrolled_at` = PREMIÈRE ouverture de l'accès, jamais avancée ensuite : c'est le point
     * de départ des leçons programmées. Un renouvellement prolonge l'accès sans refermer les
     * leçons déjà ouvertes (un élève qui renouvelle ne doit pas re-attendre 30 jours).
     */
    public function markValidated(): void
    {
        $this->forceFill([
            'status' => EnrollmentStatus::Validee,
            'enrolled_at' => $this->enrolled_at ?? now(),
            'access_type' => EnrollmentAccess::Progressif,
            'module_ids' => null,
            'expires_at' => $this->isActive() ? $this->expires_at : $this->formation?->accessExpiry(now()),
        ])->save();
    }

    /**
     * Accès accordé ou modifié à la main par un administrateur (systeme.io : « ajouter un
     * élève ») — type d'accès, modules (accès partiel) et fin d'accès choisis par l'admin.
     * Même règle pour `enrolled_at` que `markValidated()`.
     *
     * @param  list<int|string>|null  $moduleIds
     */
    public function grantManually(EnrollmentAccess $access, ?array $moduleIds, ?\DateTimeInterface $expiresAt): void
    {
        $this->forceFill([
            'status' => EnrollmentStatus::Validee,
            'enrolled_at' => $this->enrolled_at ?? now(),
            'access_type' => $access,
            'module_ids' => $access === EnrollmentAccess::Partiel ? array_values(array_map('intval', $moduleIds ?? [])) : null,
            'expires_at' => $expiresAt,
        ])->save();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
