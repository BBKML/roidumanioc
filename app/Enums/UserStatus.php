<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UserStatus: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case Actif = 'actif';
    case EnAttente = 'en_attente';
    case Suspendu = 'suspendu';

    public function label(): string
    {
        return match ($this) {
            self::Actif => 'Actif',
            self::EnAttente => 'En attente',
            self::Suspendu => 'Suspendu',
        };
    }

    public function canLogin(): bool
    {
        return $this !== self::Suspendu;
    }
}
