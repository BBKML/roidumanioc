<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Cycle de vie d'une collaboration, ouverte automatiquement dès qu'une ConnectionRequest
 * atteint `collaboration_confirmee` (l'« Accord » du parcours en 4 étapes : Demande →
 * Discussion → Accord → Reçu).
 *
 * Chemin nominal : `en_cours` (accord conclu — paiement et livraison s'organisent
 * directement entre les deux parties, par WhatsApp) → `terminee` (l'acheteur confirme la
 * réception, Collaboration::markReceived()). Les anciennes étapes de paiement déclaré /
 * confirmé et de livraison ont été retirées (simplification demandée par le client) ; la
 * migration `2026_12_28_000003_simplify_collaborations` a remappé les valeurs existantes.
 *
 * `litige` (pouvoir admin exclusif, markDisputed()) et `annulee` (une des parties, depuis
 * `en_cours`) gèlent la collaboration.
 */
enum CollaborationStatus: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case EnCours = 'en_cours';
    case Terminee = 'terminee';
    case Litige = 'litige';
    case Annulee = 'annulee';

    public function label(): string
    {
        return match ($this) {
            self::EnCours => 'Accord conclu',
            self::Terminee => 'Terminée',
            self::Litige => 'Litige',
            self::Annulee => 'Annulée',
        };
    }

    /** @return array<int, self> */
    public static function happyPath(): array
    {
        return [self::EnCours, self::Terminee];
    }
}
