<?php

namespace App\Filament\Resources\SiteContents\Pages;

use App\Filament\Resources\SiteContents\SiteContentResource;
use Filament\Resources\Pages\ListRecords;

class ListSiteContents extends ListRecords
{
    protected static string $resource = SiteContentResource::class;

    public function getSubheading(): ?string
    {
        return 'Tous les textes et images de la vitrine, section par section. Chaque enregistrement met le site à jour immédiatement. Témoignages, distinctions et partenaires ont leur propre écran dans ce menu.';
    }
}
