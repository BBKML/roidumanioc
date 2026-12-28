<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum FormationAccess: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case Gratuit = 'gratuit';
    case Premium = 'premium';

    public function label(): string
    {
        return $this === self::Gratuit ? 'Gratuit' : 'Premium';
    }
}
