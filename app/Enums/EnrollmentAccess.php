<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * Type d'accès d'une inscription — les trois choix de systeme.io quand on ajoute un élève.
 * L'achat normal (paiement vérifié, formation gratuite) donne toujours « progressif ».
 */
enum EnrollmentAccess: string implements HasColor, HasDescription, HasLabel
{
    case Progressif = 'progressif'; // le programme tel que configuré (ouvertures programmées comprises)
    case Complet = 'complet';       // toutes les leçons tout de suite, sans délai d'attente
    case Partiel = 'partiel';       // seulement les modules choisis

    public function label(): string
    {
        return match ($this) {
            self::Progressif => 'Progressif',
            self::Complet => 'Complet',
            self::Partiel => 'Partiel',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Progressif => 'Suit le programme : les leçons programmées s\'ouvrent à leur date.',
            self::Complet => 'Toutes les leçons sont ouvertes immédiatement, sans attente.',
            self::Partiel => 'Seulement les modules choisis ci-dessous.',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Progressif => 'gray',
            self::Complet => 'success',
            self::Partiel => 'warning',
        };
    }
}
