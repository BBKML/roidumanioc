<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Machine à états du parcours de commande producteur↔acheteur (voir App\Models\CropOrder).
 *
 * Simplifiée à l'extrême (audit produit : « Le Roi du Manioc est uniquement une marketplace
 * qui met en relation producteur et acheteur — producteur et acheteur s'accordent directement
 * sur le produit, le prix, la livraison et le paiement ») — l'admin n'intervient plus dans le
 * déroulement normal d'une commande, seulement en cas de litige. Chemin nominal :
 * EnAttenteProducteur -> Acceptee -> PropositionEnvoyee -> CommandeConfirmee -> Livree.
 *
 * `PropositionEnvoyee` : le producteur a soumis un prix + des frais de livraison, visibles
 * IMMÉDIATEMENT de l'acheteur (plus de validation admin intermédiaire). L'acheteur accepte
 * (-> CommandeConfirmee, le total devient définitif) ou refuse (-> retour à Acceptee, le
 * producteur peut resoumettre un nouveau prix — pas de négociation ligne par ligne, juste un
 * aller-retour simple).
 *
 * Refusee (refus initial du producteur, depuis EnAttenteProducteur uniquement) et Annulee
 * (abandon avant confirmation, par l'une ou l'autre partie) sont deux issues terminales
 * négatives distinctes — voir CropOrder::refuse()/cancel().
 *
 * Litige (§14/§25) : déclenché exclusivement par l'admin via CropOrder::markDisputed() —
 * jamais automatiquement, jamais par une partie. Gèle les transitions normales ; résolu par
 * resolveDispute() qui restaure le statut d'avant litige (`disputed_from_status`), jamais un
 * statut fixe unique. Volontairement absent de happyPath() et de isTerminal() — c'est le SEUL
 * pouvoir normal de l'admin sur ce parcours (§7 : « fonctionnement normal = admin aucune
 * intervention, problème/litige = admin intervention possible »).
 *
 * Une fois `commande_confirmee`, la livraison est organisée DIRECTEMENT entre producteur et
 * acheteur (aucun suivi applicatif — ni aide admin, ni mode auto-organisé distinct comme
 * avant cette simplification) : seul un bouton « J'ai reçu ma commande » (acheteur
 * uniquement, CropOrder::markDelivered()) fait passer à `livree`.
 */
enum CropOrderStatus: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case EnAttenteProducteur = 'en_attente_producteur';
    case Acceptee = 'acceptee';
    case PropositionEnvoyee = 'proposition_envoyee';
    case CommandeConfirmee = 'commande_confirmee';
    case Livree = 'livree';
    case Refusee = 'refusee';
    case Annulee = 'annulee';
    case Litige = 'litige';

    public function label(): string
    {
        return match ($this) {
            self::EnAttenteProducteur => 'En attente du producteur',
            self::Acceptee => 'Acceptée',
            self::PropositionEnvoyee => 'Proposition envoyée',
            self::CommandeConfirmee => 'Commande confirmée',
            self::Livree => 'Livrée',
            self::Refusee => 'Refusée',
            self::Annulee => 'Annulée',
            self::Litige => 'Litige',
        };
    }

    /** Étapes du chemin nominal, dans l'ordre — sert au stepper visuel. */
    public static function happyPath(): array
    {
        return [
            self::EnAttenteProducteur, self::Acceptee, self::PropositionEnvoyee,
            self::CommandeConfirmee, self::Livree,
        ];
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Livree, self::Refusee, self::Annulee], true);
    }
}
