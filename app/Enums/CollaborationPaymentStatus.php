<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CollaborationPaymentStatus: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case Declare = 'declare';
    case Confirme = 'confirme';
    case Conteste = 'conteste';

    public function label(): string
    {
        return match ($this) {
            self::Declare => 'Déclaré',
            self::Confirme => 'Confirmé',
            self::Conteste => 'Contesté',
        };
    }
}
