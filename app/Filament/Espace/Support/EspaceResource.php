<?php

namespace App\Filament\Espace\Support;

use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;

/**
 * Base des ressources de « Mon espace » — même raison que `EspacePage` : des URL toujours
 * générées pour le panneau `espace`, d'où qu'elles soient demandées.
 */
abstract class EspaceResource extends Resource
{
    public static function getUrl(?string $name = null, array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?Model $tenant = null, bool $shouldGuessMissingParameters = false, ?string $configuration = null): string
    {
        return parent::getUrl($name, $parameters, $isAbsolute, $panel ?? 'espace', $tenant, $shouldGuessMissingParameters, $configuration);
    }
}
