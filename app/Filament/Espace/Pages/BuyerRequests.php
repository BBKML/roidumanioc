<?php

namespace App\Filament\Espace\Pages;

use App\Enums\ConnectionRequestStatus;
use App\Filament\Espace\Concerns\ListsConnectionRequests;
use App\Filament\Espace\Concerns\RequiresBuyerProfile;
use App\Filament\Espace\Support\EspacePage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use UnitEnum;

/** Demandes de mise en relation côté acheteur (reçues sur ses besoins, envoyées à des offres). */
class BuyerRequests extends EspacePage implements HasTable
{
    use InteractsWithTable, ListsConnectionRequests {
        ListsConnectionRequests::table insteadof InteractsWithTable;
    }
    use RequiresBuyerProfile;

    protected static ?string $slug = 'acheteur/demandes';

    protected static ?string $title = 'Mes demandes (acheteur)';

    protected static ?string $navigationLabel = 'Mes demandes (acheteur)';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Mon royaume';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.espace.pages.table-page';

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) auth()->user()?->isBuyer();
    }

    public static function getNavigationBadge(): ?string
    {
        $profile = auth()->user()?->buyerProfile;

        if (! $profile) {
            return null;
        }

        $count = $profile->connectionRequests()
            ->where('requester_user_id', '!=', auth()->id())
            ->where('status', ConnectionRequestStatus::EnAttente)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public function getSubheading(): ?string
    {
        return 'Les demandes reçues sur vos besoins et celles que vous avez envoyées en contactant une offre.';
    }

    protected function requestsRelation(): ?HasMany
    {
        return auth()->user()->buyerProfile?->connectionRequests();
    }

    protected function otherPartyColumn(): TextColumn
    {
        return TextColumn::make('producerProfile.business_name')
            ->label('Producteur');
    }
}
