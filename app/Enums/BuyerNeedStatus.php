<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum BuyerNeedStatus: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case Ouvert = 'ouvert';
    case Satisfait = 'satisfait';
    case Expire = 'expire';
    case Ferme = 'ferme';

    public function label(): string
    {
        return match ($this) {
            self::Ouvert => 'Ouvert',
            self::Satisfait => 'Satisfait',
            self::Expire => 'Expiré',
            self::Ferme => 'Fermé',
        };
    }
}
