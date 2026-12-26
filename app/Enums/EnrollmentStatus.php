<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EnrollmentStatus: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case Paiement = 'paiement';   // en attente de vérification du paiement
    case Validee = 'validee';     // accès accordé
    case Refuse = 'refuse';

    public function label(): string
    {
        return match ($this) {
            self::Paiement => 'Paiement à vérifier',
            self::Validee => 'Validée',
            self::Refuse => 'Refusée',
        };
    }

    public function grantsAccess(): bool
    {
        return $this === self::Validee;
    }
}
