<?php

namespace App\Filament\Espace\Pages;

use App\Filament\Espace\Support\EspacePage;
use App\Support\MemberSpaces;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * « Mes paiements » (`/mon-espace/paiements`) — les paiements de FORMATIONS déclarés par le
 * membre, avec leur statut (en vérification, confirmé, refusé + motif, renvoyer). Séparés des
 * achats boutique/annonces (`Orders`) : quelqu'un qui n'a acheté qu'une formation ne doit pas
 * passer par une page « commandes » qui parle de livraison et de producteurs.
 */
class MyPayments extends EspacePage
{
    protected static ?string $slug = 'paiements';

    protected static ?string $title = 'Mes paiements';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Formations';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.espace.pages.my-payments';

    public static function shouldRegisterNavigation(): bool
    {
        return MemberSpaces::current()->showFormationPayments();
    }

    public function getSubheading(): ?string
    {
        return 'Vos paiements de formations et leur vérification. Votre accès s\'ouvre dès que l\'équipe a confirmé le paiement.';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'payments' => Auth::user()->payments()
                ->whereNotNull('enrollment_id')
                ->with('enrollment.formation')
                ->latest('submitted_at')
                ->get(),
        ];
    }
}
