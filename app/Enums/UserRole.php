<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case Admin = 'admin';
    case Apprenant = 'apprenant';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Apprenant => 'Apprenant',
        };
    }

    public function isStaff(): bool
    {
        return $this === self::Admin;
    }
}
