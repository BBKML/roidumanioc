<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CropOfferStatus: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case Brouillon = 'brouillon';
    case Publiee = 'publiee';
    case Indisponible = 'indisponible';
    case Archivee = 'archivee';

    public function label(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::Publiee => 'Publiée',
            self::Indisponible => 'Indisponible',
            self::Archivee => 'Archivée',
        };
    }
}
