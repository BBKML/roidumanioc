<?php

namespace App\Models;

use App\Enums\CollaborationPaymentStatus;
use App\Enums\CropOrderStatus;
use App\Events\CropOrderAccepted;
use App\Events\CropOrderCancelled;
use App\Events\CropOrderConfirmed;
use App\Events\CropOrderDelivered;
use App\Events\CropOrderPaymentDeclared;
use App\Events\CropOrderPriceProposed;
use App\Events\CropOrderPriceRefused;
use App\Events\CropOrderRefused;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Parcours de commande structuré producteur↔acheteur — délibérément SÉPARÉ du système de
 * mise en relation par chat (ConnectionRequest/Conversation/Collaboration, §14), qui reste
 * intact. Ici, pas de discussion libre : un objet métier avec des statuts explicites.
 *
 * Simplifié à l'extrême (audit produit) : Le Roi du Manioc est UNIQUEMENT une marketplace de
 * mise en relation — producteur et acheteur s'accordent directement sur le produit, le prix,
 * la livraison et le paiement, sans aucune étape administrative dans le parcours normal.
 * L'admin n'a plus qu'UN SEUL pouvoir propre ici : le litige (§7). Chemin nominal : cf.
 * App\Enums\CropOrderStatus::happyPath().
 *
 * Mêmes conventions que ConnectionRequest/Collaboration : chaque transition est gardée par un
 * prédicat `canXxxBy()` réutilisé par CropOrderPolicy ET par la méthode elle-même (défense en
 * profondeur), chaque transition est idempotente (renvoie false plutôt que lever une
 * exception), aucun contournement admin sur les actions réservées aux parties (voir
 * AppServiceProvider).
 */
class CropOrder extends Model
{
    use LogsActivity;

    protected $fillable = [
        'crop_offer_id', 'producer_profile_id', 'buyer_profile_id',
        'product_name', 'variety', 'requested_quantity', 'requested_unit',
        'delivery_location', 'desired_date', 'delivery_notes', 'payment_method',
        'quality_expected', 'buyer_message', 'status', 'refusal_reason',
        'product_price_total', 'delivery_conditions_note', 'delivery_fee_agreed',
        'total_amount', 'accepted_at', 'confirmed_at', 'delivered_at', 'cancelled_at',
        'disputed_from_status',
    ];

    protected function casts(): array
    {
        return [
            'requested_quantity' => 'decimal:2',
            'desired_date' => 'date',
            'status' => CropOrderStatus::class,
            'product_price_total' => 'integer',
            'delivery_fee_agreed' => 'integer',
            'total_amount' => 'integer',
            'accepted_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('crop_order');
    }

    /* ----------------------------------------------------------------
     |  Relations
     |---------------------------------------------------------------- */

    public function cropOffer(): BelongsTo
    {
        return $this->belongsTo(CropOffer::class);
    }

    public function producerProfile(): BelongsTo
    {
        return $this->belongsTo(ProducerProfile::class);
    }

    public function buyerProfile(): BelongsTo
    {
        return $this->belongsTo(BuyerProfile::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CropOrderPayment::class);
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

    /** L'autre partie que `$actor` — pour notifier celui qui n'a pas agi. */
    public function otherParty(User $actor): User
    {
        return $this->isProducer($actor) ? $this->buyerProfile->user : $this->producerProfile->user;
    }

    /**
     * Lien wa.me pré-rempli vers l'AUTRE partie — moyen de contact déjà utilisé ailleurs dans
     * l'app (App\Models\Order::whatsappLink()), réutilisé tel quel plutôt que d'exposer un
     * numéro brut : une fois la commande confirmée, producteur et acheteur organisent la
     * livraison directement entre eux (§4), Le Roi du Manioc ne s'en mêle plus. `users.phone`
     * est déjà stocké normalisé (chiffres locaux, sans indicatif — voir App\Support\
     * PhoneNumber), d'où le simple préfixe `225`.
     */
    public function whatsappLinkFor(User $viewer): ?string
    {
        $other = $this->otherParty($viewer);

        if (! $other->phone) {
            return null;
        }

        $text = "Bonjour, à propos de la commande « {$this->product_name} » sur Le Roi du Manioc.";

        // Même normalisation que App\Models\Order::whatsappLink() : `users.phone` garde le 0
        // initial d'un numéro local (PhoneNumber::normalize() ne retire que 225/00225), donc
        // il faut le retirer soi-même avant d'ajouter l'indicatif pour le lien wa.me.
        return 'https://wa.me/225'.ltrim($other->phone, '0').'?text='.rawurlencode($text);
    }

    /* ----------------------------------------------------------------
     |  Prédicats de garde (policy + modèle)
     |---------------------------------------------------------------- */

    public function canBeAcceptedBy(User $user): bool
    {
        return $this->status === CropOrderStatus::EnAttenteProducteur && $this->isProducer($user);
    }

    public function canBeRefusedBy(User $user): bool
    {
        return $this->status === CropOrderStatus::EnAttenteProducteur && $this->isProducer($user);
    }

    public function canBeCancelledBy(User $user): bool
    {
        return match ($this->status) {
            CropOrderStatus::EnAttenteProducteur => $this->isBuyer($user),
            CropOrderStatus::Acceptee, CropOrderStatus::PropositionEnvoyee => $this->isParty($user),
            default => false,
        };
    }

    /** Le producteur fixe son prix + ses frais de livraison — visibles immédiatement de l'acheteur, jamais d'étape admin. */
    public function canSubmitPriceProposalBy(User $user): bool
    {
        return $this->status === CropOrderStatus::Acceptee && $this->isProducer($user);
    }

    public function canAcceptPriceProposalBy(User $user): bool
    {
        return $this->status === CropOrderStatus::PropositionEnvoyee && $this->isBuyer($user);
    }

    /** Renvoie au producteur pour un nouveau prix — pas de négociation ligne par ligne, un aller-retour simple. */
    public function canRefusePriceProposalBy(User $user): bool
    {
        return $this->status === CropOrderStatus::PropositionEnvoyee && $this->isBuyer($user);
    }

    /** Seul l'acheteur confirme avoir reçu la marchandise (même logique que CollaborationDeliveryStatus::Receptionnee). */
    public function canMarkDeliveredBy(User $user): bool
    {
        return $this->status === CropOrderStatus::CommandeConfirmee && $this->isBuyer($user);
    }

    /** Pouvoir admin exclusif — jamais une partie (§7, symétrique de Collaboration::canBeDisputedBy). */
    public function canBeDisputedBy(User $user): bool
    {
        return $user->isAdmin()
            && ! in_array($this->status, [CropOrderStatus::Livree, CropOrderStatus::Refusee, CropOrderStatus::Annulee, CropOrderStatus::Litige], true);
    }

    /** Résoudre un litige = pouvoir admin symétrique à markDisputed() (même famille que Collaboration::canResolveDisputeBy). */
    public function canResolveDisputeBy(User $user): bool
    {
        return $user->isAdmin() && $this->status === CropOrderStatus::Litige;
    }

    /** Une seule fois par (commande, auteur) — cf. contrainte unique en base. */
    public function canBeReviewedBy(User $user): bool
    {
        return $this->status === CropOrderStatus::Livree
            && $this->isParty($user)
            && ! $this->reviews()->where('rater_id', $user->id)->exists();
    }

    /**
     * Déclaration côté acheteur — possible dès que le total est fixé (CommandeConfirmee et
     * au-delà), tant que la commande n'est ni terminale ni en litige. Side channel : ne
     * bloque JAMAIS les transitions de livraison, plusieurs déclarations (paiements
     * partiels) restent possibles. Le Roi du Manioc ne touche pas l'argent (§8) — aucune
     * validation admin ici, jamais.
     */
    public function canDeclarePaymentBy(User $user): bool
    {
        return $this->total_amount !== null
            && ! $this->status->isTerminal()
            && $this->status !== CropOrderStatus::Litige
            && $this->isBuyer($user);
    }

    /** Même garde pour confirmer ou contester — c'est la réponse du producteur à la DERNIÈRE déclaration en attente. */
    public function canRespondToPaymentBy(User $user): bool
    {
        return $this->isProducer($user)
            && $this->latestPayment()?->status === CollaborationPaymentStatus::Declare;
    }

    /**
     * Trié par `id` (pas `created_at`, dont la granularité à la seconde peut faire égalité
     * entre deux déclarations rapprochées) pour garantir l'ordre d'insertion réel.
     */
    public function latestPayment(): ?CropOrderPayment
    {
        return $this->payments()->latest('id')->first();
    }

    /* ----------------------------------------------------------------
     |  Transitions
     |---------------------------------------------------------------- */

    public function accept(User $producer): bool
    {
        if (! $this->canBeAcceptedBy($producer)) {
            return false;
        }

        $this->update(['status' => CropOrderStatus::Acceptee, 'accepted_at' => now()]);
        event(new CropOrderAccepted($this));

        return true;
    }

    public function refuse(User $producer, ?string $reason = null): bool
    {
        if (! $this->canBeRefusedBy($producer)) {
            return false;
        }

        $this->update(['status' => CropOrderStatus::Refusee, 'refusal_reason' => $reason]);
        event(new CropOrderRefused($this));

        return true;
    }

    public function cancel(User $actor): bool
    {
        if (! $this->canBeCancelledBy($actor)) {
            return false;
        }

        $this->update(['status' => CropOrderStatus::Annulee, 'cancelled_at' => now()]);
        event(new CropOrderCancelled($this, $actor));

        return true;
    }

    /**
     * Le producteur fixe le prix TOTAL du produit et ses frais de livraison — visibles
     * IMMÉDIATEMENT de l'acheteur (plus d'étape de validation admin intermédiaire, cf. audit
     * produit). Peut être appelée plusieurs fois de suite (tant que le statut est `acceptee`,
     * y compris après un refus de l'acheteur qui ramène ici) : chaque soumission écrase
     * simplement la précédente, pas d'historique ligne par ligne à conserver.
     */
    public function submitPriceProposal(User $producer, int $productPriceTotal, int $deliveryFee, ?string $note = null): bool
    {
        if (! $this->canSubmitPriceProposalBy($producer)) {
            return false;
        }

        $isFirst = $this->product_price_total === null;

        $this->update([
            'product_price_total' => $productPriceTotal,
            'delivery_fee_agreed' => $deliveryFee,
            'delivery_conditions_note' => $note,
            'status' => CropOrderStatus::PropositionEnvoyee,
        ]);

        event(new CropOrderPriceProposed($this, $producer, isFirst: $isFirst));

        return true;
    }

    /** L'acheteur accepte le prix proposé — le total devient définitif (§3/§4). */
    public function acceptPriceProposal(User $buyer): bool
    {
        if (! $this->canAcceptPriceProposalBy($buyer)) {
            return false;
        }

        $this->update([
            'total_amount' => ($this->product_price_total ?? 0) + ($this->delivery_fee_agreed ?? 0),
            'status' => CropOrderStatus::CommandeConfirmee,
            'confirmed_at' => now(),
        ]);

        event(new CropOrderConfirmed($this, $buyer));

        return true;
    }

    /** L'acheteur refuse le prix proposé — retour au producteur, qui peut soumettre un nouveau prix. */
    public function refusePriceProposal(User $buyer): bool
    {
        if (! $this->canRefusePriceProposalBy($buyer)) {
            return false;
        }

        $this->update(['status' => CropOrderStatus::Acceptee]);
        event(new CropOrderPriceRefused($this, $buyer));

        return true;
    }

    /**
     * Seule action de livraison qui subsiste après la simplification (§4/§6) : la livraison
     * elle-même est organisée DIRECTEMENT entre producteur et acheteur, sans aucun suivi
     * applicatif — ce bouton ne fait que clore la commande une fois la marchandise reçue.
     */
    public function markDelivered(User $buyer): bool
    {
        if (! $this->canMarkDeliveredBy($buyer)) {
            return false;
        }

        $this->update(['status' => CropOrderStatus::Livree, 'delivered_at' => now()]);
        event(new CropOrderDelivered($this, $buyer));

        return true;
    }

    /**
     * Pouvoir admin exclusif (§7) : gèle les transitions normales. Retient le statut courant
     * dans `disputed_from_status` pour pouvoir y revenir exactement à la résolution —
     * CropOrder n'a pas un seul état « actif » unique comme Collaboration::EnCours. Motif
     * journalisé via l'activity log (pas de colonne dédiée, même patron que
     * Collaboration::markDisputed()).
     */
    public function markDisputed(User $admin, string $reason): bool
    {
        if (! $this->canBeDisputedBy($admin)) {
            return false;
        }

        $this->update([
            'disputed_from_status' => $this->status->value,
            'status' => CropOrderStatus::Litige,
        ]);

        activity('crop_order')
            ->performedOn($this)
            ->causedBy($admin)
            ->withProperties(['reason' => $reason])
            ->log('Litige signalé : '.$reason);

        return true;
    }

    /**
     * Un litige n'est pas une impasse : l'admin le résout en restaurant le statut d'avant
     * litige (`disputed_from_status`) — jamais un statut fixe, ni `livree` directement (ce
     * serait décider à la place des parties). Motif journalisé de la même façon que
     * markDisputed() (pas de colonne dédiée).
     */
    public function resolveDispute(User $admin, string $resolution): bool
    {
        if (! $this->canResolveDisputeBy($admin)) {
            return false;
        }

        $this->update([
            'status' => CropOrderStatus::from($this->disputed_from_status ?? CropOrderStatus::CommandeConfirmee->value),
            'disputed_from_status' => null,
        ]);

        activity('crop_order')
            ->performedOn($this)
            ->causedBy($admin)
            ->withProperties(['resolution' => $resolution])
            ->log('Litige résolu : '.$resolution);

        return true;
    }

    public function declarePayment(User $buyer, int $amountDeclared, string $method, ?string $note = null): bool
    {
        if (! $this->canDeclarePaymentBy($buyer)) {
            return false;
        }

        $payment = $this->payments()->create([
            'declared_by' => $buyer->id,
            'amount_declared' => $amountDeclared,
            'method' => $method,
            'note' => $note,
            'declared_at' => now(),
            'status' => CollaborationPaymentStatus::Declare,
        ]);

        event(new CropOrderPaymentDeclared($this, $payment));

        return true;
    }

    public function confirmPayment(User $producer): bool
    {
        if (! $this->canRespondToPaymentBy($producer)) {
            return false;
        }

        $this->latestPayment()?->update([
            'status' => CollaborationPaymentStatus::Confirme,
            'confirmed_by' => $producer->id,
            'confirmed_at' => now(),
        ]);

        return true;
    }

    /** Le producteur n'a pas reçu ce qui a été déclaré — l'acheteur peut redéclarer (side channel, jamais de litige automatique). */
    public function contestPayment(User $producer, string $reason): bool
    {
        if (! $this->canRespondToPaymentBy($producer)) {
            return false;
        }

        $this->latestPayment()?->update([
            'status' => CollaborationPaymentStatus::Conteste,
            'confirmed_by' => $producer->id,
            'confirmed_at' => now(),
            'note' => $reason,
        ]);

        return true;
    }

    /** Somme des déclarations CONFIRMÉES uniquement (une déclaration contestée ne compte pas). */
    public function amountPaid(): int
    {
        return (int) $this->payments()->where('status', CollaborationPaymentStatus::Confirme)->sum('amount_declared');
    }

    /** Null tant que le total n'est pas fixé (avant CommandeConfirmee) — pas encore de montant à solder. */
    public function amountRemaining(): ?int
    {
        if ($this->total_amount === null) {
            return null;
        }

        return max(0, $this->total_amount - $this->amountPaid());
    }

    /**
     * Position (0-indexée) atteinte dans le chemin nominal — pour le stepper visuel. Même
     * logique que ConnectionRequest::furthestHappyPathIndex() (repli sur la dernière entrée
     * de l'historique LogsActivity pour les statuts terminaux négatifs).
     */
    public function furthestHappyPathIndex(): ?int
    {
        $happyValues = array_map(fn (CropOrderStatus $s) => $s->value, CropOrderStatus::happyPath());

        $index = array_search($this->status->value, $happyValues, true);
        if ($index !== false) {
            return $index;
        }

        $previous = $this->activities()->latest()->first()?->properties['old']['status'] ?? null;
        $index = $previous ? array_search($previous, $happyValues, true) : false;

        return $index === false ? null : $index;
    }
}
