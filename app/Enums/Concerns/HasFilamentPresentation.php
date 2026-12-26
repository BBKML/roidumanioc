<?php

namespace App\Enums\Concerns;

use App\Support\StatusColor;

/**
 * Présentation Filament d'un enum de statut : libellé français (`label()`, déjà défini par
 * chaque enum) et couleur de badge partagée avec l'ancien back-office (StatusColor).
 * Utilisé avec `implements HasLabel, HasColor` — les badges, filtres et listes déroulantes
 * de Filament affichent alors automatiquement le bon libellé et la bonne couleur.
 */
trait HasFilamentPresentation
{
    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return StatusColor::filament($this);
    }
}
