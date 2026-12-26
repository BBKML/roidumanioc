<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CropUnit: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case Kg = 'kg';
    case Sac = 'sac';
    case Tonne = 'tonne';
    case Unite = 'unite';

    public function label(): string
    {
        return match ($this) {
            self::Kg => 'Kg',
            self::Sac => 'Sac',
            self::Tonne => 'Tonne',
            self::Unite => 'Unité',
        };
    }
}
