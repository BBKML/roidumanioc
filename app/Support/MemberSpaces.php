<?php

namespace App\Support;

use App\Enums\EnrollmentStatus;
use App\Models\User;

/**
 * Ce que le menu et le tableau de bord de « Mon espace » montrent à un membre, selon ce
 * qu'il a RÉELLEMENT sur la plateforme — retour client : quelqu'un qui achète une formation
 * ne doit pas se retrouver face à la marketplace, aux espaces producteur/acheteur et à la
 * communauté, qui n'ont rien à voir avec son achat.
 *
 *  - Formations : s'il suit/a payé une formation, ou s'il n'a encore rien d'autre (nouveau
 *    compte : c'est la porte d'entrée naturelle).
 *  - Espace producteur / acheteur : seulement une fois le profil activé (l'activation se
 *    propose dans « Mon compte » et sur le tableau de bord d'un nouveau venu, jamais en
 *    accroche permanente dans le menu).
 *  - Marketplace / communauté : pour les producteurs et acheteurs, ou pour qui a déjà acheté
 *    en boutique / sur une annonce.
 *
 * Ne masque que des ENTRÉES DE MENU : chaque page reste joignable par son adresse (un lien
 * d'e-mail, la page publique…), avec ses propres règles d'accès.
 *
 * Calculé une fois par requête (la barre latérale interroge chaque page séparément).
 */
final class MemberSpaces
{
    private function __construct(
        public readonly bool $isAdmin,
        public readonly bool $isProducer,
        public readonly bool $isBuyer,
        public readonly bool $hasFormations,
        public readonly bool $hasFormationPayments,
        public readonly bool $hasPurchases,
    ) {}

    public static function for(?User $user): self
    {
        if ($user === null) {
            return new self(false, false, false, false, false, false);
        }

        $key = 'member_spaces.'.$user->id;
        $cached = request()->attributes->get($key);

        if ($cached instanceof self) {
            return $cached;
        }

        $spaces = new self(
            isAdmin: $user->isAdmin(),
            isProducer: $user->isProducer(),
            isBuyer: $user->isBuyer(),
            hasFormations: $user->enrollments()
                ->whereIn('status', [EnrollmentStatus::Validee, EnrollmentStatus::Paiement])
                ->exists(),
            hasFormationPayments: $user->payments()->whereNotNull('enrollment_id')->exists(),
            hasPurchases: $user->orders()->exists(),
        );

        request()->attributes->set($key, $spaces);

        return $spaces;
    }

    public static function current(): self
    {
        return self::for(auth()->user());
    }

    /** Oublie le calcul de la requête en cours (après une activation de profil, un achat…). */
    public static function forget(?User $user = null): void
    {
        $user ??= auth()->user();

        if ($user) {
            request()->attributes->remove('member_spaces.'.$user->id);
        }
    }

    /** Ni producteur ni acheteur : un apprenant (ou un compte tout neuf). */
    public function isLearnerOnly(): bool
    {
        return ! $this->isProducer && ! $this->isBuyer;
    }

    /** Compte tout neuf : rien acheté, rien suivi, aucun espace activé. */
    public function isNewcomer(): bool
    {
        return ! $this->isAdmin && $this->isLearnerOnly() && ! $this->hasFormations && ! $this->hasPurchases;
    }

    public function showFormations(): bool
    {
        return $this->isAdmin || $this->hasFormations || $this->isLearnerOnly();
    }

    public function showProgress(): bool
    {
        return $this->isAdmin || $this->hasFormations;
    }

    public function showFormationPayments(): bool
    {
        return $this->hasFormationPayments;
    }

    public function showMarketplace(): bool
    {
        return $this->isAdmin || ! $this->isLearnerOnly() || $this->hasPurchases;
    }

    public function showOrders(): bool
    {
        return ! $this->isLearnerOnly() || $this->hasPurchases;
    }

    public function showCommunity(): bool
    {
        return $this->isAdmin || ! $this->isLearnerOnly();
    }
}
