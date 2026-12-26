<?php

namespace App\Support;

/**
 * Normalise les numéros de téléphone en un format canonique (chiffres uniquement,
 * indicatif Côte d'Ivoire +225/00225 retiré) afin qu'ils puissent servir
 * d'identifiant de connexion fiable et unique en base.
 */
class PhoneNumber
{
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw);

        if ($digits === '' || $digits === null) {
            return null;
        }

        if (strlen($digits) > 10 && str_starts_with($digits, '00225')) {
            $digits = substr($digits, 5);
        } elseif (strlen($digits) > 10 && str_starts_with($digits, '225')) {
            $digits = substr($digits, 3);
        }

        return $digits;
    }

    /**
     * Numéro au format attendu par wa.me (indicatif + numéro, chiffres seuls). Un numéro
     * local reçoit l'indicatif 225 SANS retirer son 0 initial : depuis la réforme de 2021, un
     * numéro ivoirien a 10 chiffres et le 0 en fait partie (+225 07 07 12 34 56). L'ancien code
     * retirait ce 0 et produisait un numéro faux. Un numéro déjà international (plus de 10
     * chiffres, `00` éventuel retiré) est gardé tel quel.
     */
    public static function whatsappNumber(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);

        if ($digits === '' || $digits === null) {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        return strlen($digits) <= 10 ? '225'.$digits : $digits;
    }

    /** Lien wa.me pré-rempli, ou null sans numéro. */
    public static function whatsappUrl(?string $raw, ?string $text = null): ?string
    {
        $number = self::whatsappNumber($raw);

        if ($number === null) {
            return null;
        }

        return 'https://wa.me/'.$number.(filled($text) ? '?text='.rawurlencode($text) : '');
    }
}
