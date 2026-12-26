<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RegistrationLeadStatus: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case Nouveau = 'nouveau';
    case Contacte = 'contacte';
    case Inscrit = 'inscrit';
    case Abandonne = 'abandonne';

    public function label(): string
    {
        return match ($this) {
            self::Nouveau => 'Nouveau',
            self::Contacte => 'Contacté',
            self::Inscrit => 'Inscrit',
            self::Abandonne => 'Abandonné',
        };
    }

    /** Prospect qui demande encore une action. */
    public function needsAttention(): bool
    {
        return $this === self::Nouveau;
    }
}
