<?php

namespace App\Filament\Support;

use App\Models\User;
use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Database\Eloquent\Model;

/**
 * Avatar par défaut généré localement (SVG en data-URI, initiales sur fond vert de la
 * marque) — remplace le fournisseur par défaut de Filament (ui-avatars.com), qui
 * enverrait le nom de chaque membre à un service tiers.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model $record): string
    {
        return self::for($record instanceof User ? $record->initials() : '?');
    }

    public static function for(string $initials): string
    {
        $text = htmlspecialchars(mb_substr($initials ?: '?', 0, 2), ENT_XML1);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64">'
            .'<rect width="64" height="64" rx="32" fill="#2f7a41"/>'
            .'<text x="50%" y="50%" dy=".35em" text-anchor="middle" font-family="Arial,sans-serif" font-size="24" font-weight="700" fill="#ffffff">'
            .$text.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
