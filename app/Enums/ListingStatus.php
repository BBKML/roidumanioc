<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ListingStatus: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case EnAttente = 'en_attente';
    case Validee = 'validee';
    case Refuse = 'refuse';

    public function label(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Validee => 'Publiée',
            self::Refuse => 'Refusée',
        };
    }
}
