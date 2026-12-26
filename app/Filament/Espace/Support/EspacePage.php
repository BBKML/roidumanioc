<?php

namespace App\Filament\Espace\Support;

use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;

/**
 * Base des pages de « Mon espace ».
 *
 * `getUrl()` vise TOUJOURS le panneau `espace` par défaut : appelée depuis un e-mail, une
 * notification, une page publique ou le back-office, la version d'origine de Filament
 * utiliserait le panneau courant (ou le panneau par défaut, `admin`) et pointerait vers
 * une route qui n'existe pas.
 *
 * Les paramètres de route sont retirés du NOM de route (`acheteur/offres/{offer}/commander`
 * → `filament.espace.pages.acheteur.offres.commander`) — Filament les y laisserait tels
 * quels (`…offres.{offer}.commander`).
 */
abstract class EspacePage extends Page
{
    public static function getRelativeRouteName(Panel $panel): string
    {
        return (string) str(static::getSlug($panel))
            ->replaceMatches('#/?\{[^}]+\}#', '')
            ->replace('/', '.');
    }

    public static function getUrl(array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?Model $tenant = null, bool $shouldGuessMissingParameters = false, ?string $configuration = null): string
    {
        return parent::getUrl($parameters, $isAbsolute, $panel ?? 'espace', $tenant, $shouldGuessMissingParameters, $configuration);
    }
}
