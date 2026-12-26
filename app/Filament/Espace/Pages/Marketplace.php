<?php

namespace App\Filament\Espace\Pages;

use App\Filament\Espace\Support\EspacePage;
use App\Models\MarketplaceListing;
use App\Models\ShopProduct;
use App\Support\MemberSpaces;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Marketplace : annonces des producteurs (`MarketplaceListing` — Le Roi du Manioc transmet
 * la demande au vendeur, le règlement se fait directement avec lui) + boutique officielle
 * (`ShopProduct` — commande et paiement en ligne ou à la livraison).
 */
class Marketplace extends EspacePage
{
    protected static ?string $slug = 'marketplace';

    protected static ?string $title = 'Marketplace';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Marketplace';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.espace.pages.marketplace';

    public static function shouldRegisterNavigation(): bool
    {
        return MemberSpaces::current()->showMarketplace();
    }

    public function getSubheading(): ?string
    {
        return 'Boutique officielle : commande et paiement en ligne (ou à la livraison). Annonces des producteurs : nous transmettons votre demande au vendeur, le règlement se fait directement avec lui.';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'listings' => MarketplaceListing::published()->with('seller')->latest()->get(),
            'products' => ShopProduct::active()->orderBy('position')->get(),
        ];
    }
}
