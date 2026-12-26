<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case Wave = 'wave';
    case OrangeMoney = 'orange_money';
    case MtnMomo = 'mtn_momo';
    case MoovMoney = 'moov_money';
    case Virement = 'virement';
    case Carte = 'carte';

    public function label(): string
    {
        return match ($this) {
            self::Wave => 'Wave',
            self::OrangeMoney => 'Orange Money',
            self::MtnMomo => 'MTN MoMo',
            self::MoovMoney => 'Moov Money',
            self::Virement => 'Virement bancaire',
            self::Carte => 'Carte / International',
        };
    }

    public function isMobileMoney(): bool
    {
        return in_array($this, [self::Wave, self::OrangeMoney, self::MtnMomo, self::MoovMoney], true);
    }
}
