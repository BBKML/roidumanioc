<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

/**
 * Tableau de bord UNIQUE de l'administration (Phase 16) : pilotage, inscriptions, paiements
 * à vérifier, puis mise en relation — dans cet ordre (voir le `$sort` de chaque widget).
 */
class Dashboard extends BaseDashboard
{
    protected static ?string $title = "Vue d'ensemble";

    protected static ?string $navigationLabel = "Vue d'ensemble";

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = -10;

    public function getColumns(): int|array
    {
        return ['md' => 2, 'xl' => 2];
    }

    public function getSubheading(): ?string
    {
        return 'Bonjour '.auth()->user()?->name.' — voici ce qui demande votre attention.';
    }
}
