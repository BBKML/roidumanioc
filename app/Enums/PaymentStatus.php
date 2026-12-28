<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentStatus: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case AVerifier = 'a_verifier';
    case Confirme = 'confirme';
    case Refuse = 'refuse';

    public function label(): string
    {
        return match ($this) {
            self::AVerifier => 'À vérifier',
            self::Confirme => 'Confirmé',
            self::Refuse => 'Refusé',
        };
    }
}
