<?php

namespace App\Models;

use App\Enums\CollaborationStatus;
use App\Events\CollaborationReceived;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * L'« Accord » du parcours de mise en relation en 4 étapes (Demande → Discussion → Accord →
 * Reçu), ouvert automatiquement quand une ConnectionRequest est confirmée. Le Roi du Manioc
 * ne touche pas l'argent : une fois d'accord, les deux parties règlent paiement et livraison
 * directement entre elles (lien WhatsApp, `whatsappLinkFor()`), puis l'acheteur confirme la
 * réception (`markReceived()`) et chacun peut laisser un avis.
 *
 * Mêmes conventions que ConnectionRequest : chaque transition a un prédicat `canXxxBy()`
 * réutilisé par CollaborationPolicy et par la méthode elle-même, chaque transition est
 * idempotente (renvoie false plutôt que lever une exception), aucun contournement admin sur
 * les actions réservées aux parties (cf. AppServiceProvider — seuls `markDisputed()` /
 * `resolveDispute()` restent des pouvoirs admin).
 *
 * Les tables `collaboration_payments` / `collaboration_deliveries` de l'ancien suivi
 * (paiement déclaré/confirmé, 4 étapes de livraison) sont conservées en archive, sans modèle.
 */
class Collaboration extends Model
{
    use LogsActivity;

    protected $fillable = [
        'connection_request_id', 'producer_profile_id', 'buyer_profile_id',
        'agreed_product', 'agreed_quantity', 'agreed_unit', 'agreed_price_total',
        'terms_note', 'status', 'started_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'agreed_quantity' => 'decimal:2',
            'agreed_price_total' => 'integer',
            'status' => CollaborationStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('collaboration');
    }

    /* ----------------------------------------------------------------
     |  Relations
     |---------------------------------------------------------------- */

    public function connectionRequest(): BelongsTo
    {
        return $this->belongsTo(ConnectionRequest::class);
    }

    public function producerProfile(): BelongsTo
    {
        return $this->belongsTo(ProducerProfile::class);
    }

    public function buyerProfile(): BelongsTo
    {
        return $this->belongsTo(BuyerProfile::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /* ----------------------------------------------------------------
     |  Parties
     |---------------------------------------------------------------- */

    public function isProducer(User $user): bool
    {
        return $user->id === $this->producerProfile->user_id;
    }

    public function isBuyer(User $user): bool
    {
        return $user->id === $this->buyerProfile->user_id;
    }

    public function isParty(User $user): bool
    {
        return $this->isProducer($user) || $this->isBuyer($user);
    }

    /** L'autre partie que `$actor` — pour notifier celui qui n'a pas agi (Phase 9). */
    public function otherParty(User $actor): User
    {
        return $this->isProducer($actor) ? $this->buyerProfile->user : $this->producerProfile->user;
    }

    /**
     * Lien WhatsApp vers l'AUTRE partie, une fois l'accord conclu — c'est là qu'ils règlent
     * paiement et livraison. Jamais avant l'accord (§8.2 : aucune coordonnée personnelle tant
     * qu'il n'y a pas d'accord réel) ; null si l'autre partie n'a pas de téléphone.
     */
    public function whatsappLinkFor(User $viewer): ?string
    {
        if (! $this->isParty($viewer) || $this->status === CollaborationStatus::Annulee) {
            return null;
        }

        return PhoneNumber::whatsappUrl(
            $this->otherParty($viewer)->phone,
            "Bonjour, je vous écris au sujet de notre accord « {$this->agreed_product} » sur Le Roi du Manioc."
        );
    }

    /* ----------------------------------------------------------------
     |  Prédicats de garde
     |---------------------------------------------------------------- */

    /** Seul l'acheteur confirme avoir reçu la marchandise — c'est ce qui termine l'affaire. */
    public function canMarkReceivedBy(User $user): bool
    {
        return $this->status === CollaborationStatus::EnCours && $this->isBuyer($user);
    }

    public function canBeCancelledBy(User $user): bool
    {
        return $this->status === CollaborationStatus::EnCours && $this->isParty($user);
    }

    public function canBeDisputedBy(User $user): bool
    {
        return $user->isAdmin()
            && ! in_array($this->status, [CollaborationStatus::Terminee, CollaborationStatus::Annulee, CollaborationStatus::Litige], true);
    }

    /** Résoudre un litige = pouvoir admin symétrique à markDisputed() (Phase 10, §37). */
    public function canResolveDisputeBy(User $user): bool
    {
        return $user->isAdmin() && $this->status === CollaborationStatus::Litige;
    }

    /** Une seule fois par (collaboration, auteur) — cf. contrainte unique en base. */
    public function canBeReviewedBy(User $user): bool
    {
        return $this->status === CollaborationStatus::Terminee
            && $this->isParty($user)
            && ! $this->reviews()->where('rater_id', $user->id)->exists();
    }

    /* ----------------------------------------------------------------
     |  Transitions
     |---------------------------------------------------------------- */

    public function markReceived(User $buyer): bool
    {
        if (! $this->canMarkReceivedBy($buyer)) {
            return false;
        }

        $this->update(['status' => CollaborationStatus::Terminee, 'completed_at' => now()]);

        event(new CollaborationReceived($this));

        return true;
    }

    public function cancel(User $actor): bool
    {
        if (! $this->canBeCancelledBy($actor)) {
            return false;
        }

        $this->update(['status' => CollaborationStatus::Annulee]);

        return true;
    }

    /** Motif journalisé via l'activity log (pas de colonne dédiée — cf. migration). */
    public function markDisputed(User $admin, string $reason): bool
    {
        if (! $this->canBeDisputedBy($admin)) {
            return false;
        }

        $this->update(['status' => CollaborationStatus::Litige]);

        activity('collaboration')
            ->performedOn($this)
            ->causedBy($admin)
            ->withProperties(['reason' => $reason])
            ->log('Litige signalé : '.$reason);

        return true;
    }

    /**
     * Un litige n'est pas une impasse : l'admin le résout en remettant la collaboration
     * `en_cours` (les parties reprennent la main — jamais directement `terminee`, ce
     * serait décider à leur place qu'elles se sont entendues). Motif journalisé de la
     * même façon que markDisputed() (pas de colonne dédiée).
     */
    public function resolveDispute(User $admin, string $resolution): bool
    {
        if (! $this->canResolveDisputeBy($admin)) {
            return false;
        }

        $this->update(['status' => CollaborationStatus::EnCours]);

        activity('collaboration')
            ->performedOn($this)
            ->causedBy($admin)
            ->withProperties(['resolution' => $resolution])
            ->log('Litige résolu : '.$resolution);

        return true;
    }

    /**
     * Le prix de la proposition acceptée (`agreed_price_total`) quand il y en a un ; sinon,
     * pour les statistiques (§37, « volume ESTIMÉ »), le prix indicatif de l'offre / le budget
     * du besoin d'origine — d'où « estimé ».
     */
    public function estimatedValue(): int
    {
        if ($this->agreed_price_total !== null) {
            return $this->agreed_price_total;
        }

        $cr = $this->connectionRequest;

        return $cr?->cropOffer?->price_indicative ?? $cr?->buyerNeed?->budget_indicative ?? 0;
    }
}
