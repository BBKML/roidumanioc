<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RegistrationFormStatus: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case Brouillon = 'brouillon';
    case Publiee = 'publiee';

    public function label(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::Publiee => 'Publié',
        };
    }
}
