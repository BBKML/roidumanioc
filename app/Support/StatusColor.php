<?php

namespace App\Support;

/**
 * Couleur d'affichage d'un statut (valeur d'enum) — source unique partagée par l'ancien
 * composant <x-adm.pill> (classes ok/info/warn/danger/neutral) et par le back-office
 * Filament (couleurs success/info/warning/danger/gray des badges).
 */
final class StatusColor
{
    /** valeur de statut => ton sémantique */
    private const TONES = [
        // formations / inscriptions / commandes / comptes
        'publiee' => 'ok', 'validee' => 'ok', 'confirme' => 'ok', 'actif' => 'ok', 'livree' => 'ok',
        'inscrit' => 'ok', 'ouvert' => 'ok', 'satisfait' => 'ok', 'acceptee' => 'ok',
        'collaboration_confirmee' => 'ok', 'paiement_confirme' => 'ok', 'livraison_confirmee' => 'ok',
        'terminee' => 'ok', 'commande_confirmee' => 'ok', 'visible' => 'ok', 'lu' => 'info', 'traite' => 'ok',
        'receptionnee' => 'ok',
        'expediee' => 'info', 'negociation' => 'info', 'proposition' => 'info', 'en_cours' => 'info',
        'livraison_en_cours' => 'info', 'contacte' => 'info', 'proposition_envoyee' => 'info',
        'en_preparation' => 'info', 'en_route' => 'info', 'prevue' => 'info',
        'brouillon' => 'neutral', 'masque' => 'neutral', 'termine' => 'neutral', 'ferme' => 'neutral',
        'annulee' => 'neutral', 'perimee' => 'neutral', 'archivee' => 'neutral', 'expire' => 'neutral',
        'a_verifier' => 'warn', 'paiement' => 'warn', 'en_attente' => 'warn', 'planifie' => 'warn',
        'signale' => 'warn', 'suspendu' => 'warn', 'nouveau' => 'warn', 'indisponible' => 'warn',
        'declare' => 'warn', 'paiement_declare' => 'warn', 'en_attente_producteur' => 'warn',
        'refuse' => 'danger', 'abandonne' => 'danger', 'refusee' => 'danger', 'litige' => 'danger',
        'conteste' => 'danger', 'spam' => 'danger',
    ];

    private const FILAMENT = [
        'ok' => 'success', 'info' => 'info', 'warn' => 'warning', 'danger' => 'danger', 'neutral' => 'gray',
    ];

    /** Ton « maison » (classe CSS de <x-adm.pill>). */
    public static function tone(string|\BackedEnum|null $status): string
    {
        $value = $status instanceof \BackedEnum ? $status->value : (string) $status;

        return self::TONES[$value] ?? 'neutral';
    }

    /** Couleur Filament (success | info | warning | danger | gray). */
    public static function filament(string|\BackedEnum|null $status): string
    {
        return self::FILAMENT[self::tone($status)];
    }
}
