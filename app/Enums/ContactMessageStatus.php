<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ContactMessageStatus: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case Nouveau = 'nouveau';
    case Lu = 'lu';
    case Traite = 'traite';
    case Spam = 'spam';

    public function label(): string
    {
        return match ($this) {
            self::Nouveau => 'Nouveau',
            self::Lu => 'Lu',
            self::Traite => 'Traité',
            self::Spam => 'Spam',
        };
    }

    /** Message qui demande encore une action. */
    public function needsAttention(): bool
    {
        return in_array($this, [self::Nouveau, self::Lu], true);
    }
}
