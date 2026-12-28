<?php

namespace App\Filament\Widgets;

use App\Enums\CollaborationStatus;
use App\Enums\CropOrderStatus;
use App\Filament\Resources\BuyerNeeds\BuyerNeedResource;
use App\Filament\Resources\BuyerProfiles\BuyerProfileResource;
use App\Filament\Resources\Collaborations\CollaborationResource;
use App\Filament\Resources\ConnectionRequests\ConnectionRequestResource;
use App\Filament\Resources\CropOffers\CropOfferResource;
use App\Filament\Resources\CropOrders\CropOrderResource;
use App\Filament\Resources\ProducerProfiles\ProducerProfileResource;
use App\Models\BuyerNeed;
use App\Models\BuyerProfile;
use App\Models\Collaboration;
use App\Models\ConnectionRequest;
use App\Models\CropOffer;
use App\Models\CropOrder;
use App\Models\ProducerProfile;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Section « Mise en relation » du tableau de bord unique (ex-Admin\ConnectStats, Phase 16) —
 * mêmes règles : le volume estimé exclut les collaborations annulées (§37).
 */
class ConnectStats extends StatsOverviewWidget
{
    protected static ?int $sort = 4;

    protected ?string $pollingInterval = '60s';

    protected ?string $heading = 'Mise en relation producteurs ↔ acheteurs';

    protected int|array|null $columns = 4;

    protected function getStats(): array
    {
        $volume = Collaboration::with(['connectionRequest.cropOffer', 'connectionRequest.buyerNeed'])
            ->where('status', '!=', CollaborationStatus::Annulee)
            ->get()
            ->sum(fn (Collaboration $c) => $c->estimatedValue());

        $disputes = Collaboration::where('status', 'litige')->count();
        $cropDisputes = CropOrder::where('status', CropOrderStatus::Litige)->count();
        $toVerify = ProducerProfile::whereNull('verified_at')->count();

        return [
            Stat::make('Producteurs', ProducerProfile::count())
                ->description(ProducerProfile::whereNotNull('verified_at')->count().' vérifiés · '.$toVerify.' à vérifier')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color($toVerify ? 'warning' : 'success')
                ->url(ProducerProfileResource::getUrl()),
            Stat::make('Acheteurs', BuyerProfile::count())
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->description('Espaces acheteur activés')
                ->url(BuyerProfileResource::getUrl()),
            Stat::make('Offres publiées', CropOffer::where('status', 'publiee')->count())
                ->description(CropOffer::count().' offres au total')
                ->descriptionIcon('heroicon-m-cube')
                ->url(CropOfferResource::getUrl()),
            Stat::make('Besoins ouverts', BuyerNeed::where('status', 'ouvert')->count())
                ->description(BuyerNeed::count().' besoins au total')
                ->descriptionIcon('heroicon-m-magnifying-glass')
                ->url(BuyerNeedResource::getUrl()),
            Stat::make('Demandes en cours', ConnectionRequest::whereNotIn('status', ['refusee', 'annulee', 'collaboration_confirmee'])->count())
                ->description(ConnectionRequest::count().' demandes au total')
                ->descriptionIcon('heroicon-m-link')
                ->url(ConnectionRequestResource::getUrl()),
            Stat::make('Accords conclus', Collaboration::whereNotIn('status', ['terminee', 'annulee', 'litige'])->count().' en cours')
                ->description(Collaboration::where('status', 'terminee')->count().' terminés')
                ->descriptionIcon('heroicon-m-hand-raised')
                ->url(CollaborationResource::getUrl()),
            Stat::make('Litiges ouverts', $disputes + $cropDisputes)
                ->description($disputes.' accord(s) · '.$cropDisputes.' ancienne(s) commande(s)')
                ->descriptionIcon($disputes + $cropDisputes ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($disputes + $cropDisputes ? 'danger' : 'success')
                ->url($cropDisputes && ! $disputes ? CropOrderResource::getUrl() : CollaborationResource::getUrl()),
            Stat::make('Volume des échanges', Money::fcfa($volume + (int) CropOrder::where('status', CropOrderStatus::Livree)->sum('total_amount')))
                ->description('Accords (estimé) + anciennes commandes livrées')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success')
                ->url(CropOrderResource::getUrl()),
        ];
    }
}
