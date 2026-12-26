<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EventStatus: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case Planifie = 'planifie';
    case Termine = 'termine';

    public function label(): string
    {
        return $this === self::Planifie ? 'Planifié' : 'Terminé';
    }
}
