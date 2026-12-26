<?php

namespace App\Filament\Espace\Pages;

use App\Enums\ConnectionRequestStatus;
use App\Filament\Espace\Concerns\ListsConnectionRequests;
use App\Filament\Espace\Concerns\RequiresProducerProfile;
use App\Filament\Espace\Support\EspacePage;
use App\Models\ConnectionRequest;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use UnitEnum;

/** Demandes de mise en relation côté producteur (reçues sur ses offres, envoyées à des besoins). */
class ProducerRequests extends EspacePage implements HasTable
{
    use InteractsWithTable, ListsConnectionRequests {
        ListsConnectionRequests::table insteadof InteractsWithTable;
    }
    use RequiresProducerProfile;

    protected static ?string $slug = 'producteur/demandes';

    protected static ?string $title = 'Mes demandes (producteur)';

    protected static ?string $navigationLabel = 'Mes demandes (producteur)';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Mon royaume';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.espace.pages.table-page';

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) auth()->user()?->isProducer();
    }

    public static function getNavigationBadge(): ?string
    {
        $profile = auth()->user()?->producerProfile;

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
        return 'Les demandes reçues sur vos offres et celles que vous avez envoyées en répondant à un besoin.';
    }

    protected function requestsRelation(): ?HasMany
    {
        return auth()->user()->producerProfile?->connectionRequests();
    }

    protected function otherPartyColumn(): TextColumn
    {
        return TextColumn::make('buyerProfile.company_name')
            ->label('Acheteur')
            ->state(fn (ConnectionRequest $record): string => $record->buyerProfile?->company_name ?: 'Acheteur');
    }
}
