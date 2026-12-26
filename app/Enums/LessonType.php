<?php

namespace App\Enums;

use App\Enums\Concerns\HasFilamentPresentation;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LessonType: string implements HasColor, HasLabel
{
    use HasFilamentPresentation;

    case Video = 'video';
    case Document = 'document';
    case Quiz = 'quiz';

    public function label(): string
    {
        return match ($this) {
            self::Video => 'Vidéo',
            self::Document => 'Document (PDF)',
            self::Quiz => 'Quiz',
        };
    }
}
