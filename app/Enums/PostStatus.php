<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PostStatus: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case Visible = 'visible';
    case Masque = 'masque';
    case Signale = 'signale';

    public function label(): string
    {
        return match ($this) {
            self::Visible => 'Visible',
            self::Masque => 'Masqué',
            self::Signale => 'Signalé',
        };
    }
}
