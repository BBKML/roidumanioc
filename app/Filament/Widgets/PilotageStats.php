<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\Formations\FormationResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\ContactMessage;
use App\Models\Formation;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Indicateurs du quotidien — mêmes agrégats que l'ancien Admin\Dashboard. */
class PilotageStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected ?string $heading = 'Pilotage';

    protected function getStats(): array
    {
        $pending = Payment::toVerify()->count();
        $pendingSum = (int) Payment::toVerify()->sum('amount');

        $revenueOnline = (int) Payment::where('status', 'confirme')->sum('amount');
        $revenueDelivery = (int) Order::where('status', OrderStatus::Livree)
            ->where('payment_mode', 'on_delivery')
            ->get()
            ->sum(fn (Order $o) => $o->total());

        $ordersToPrepare = Order::where('status', OrderStatus::Validee)->count();
        $ordersInDelivery = Order::where('status', OrderStatus::Expediee)->count();
        $newMessages = ContactMessage::inbox()->count();

        return [
            Stat::make('Paiements à vérifier', $pending)
                ->description($pending ? Money::fcfa($pendingSum).' en attente' : 'Tout est à jour')
                ->descriptionIcon($pending ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($pending ? 'warning' : 'success')
                ->url(PaymentResource::getUrl()),
            Stat::make("Chiffre d'affaires encaissé", Money::fcfa($revenueOnline + $revenueDelivery))
                ->description('En ligne '.Money::fcfa($revenueOnline).' · à la livraison '.Money::fcfa($revenueDelivery))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
            Stat::make('Commandes à préparer', $ordersToPrepare)
                ->description($ordersInDelivery.' en cours de livraison')
                ->descriptionIcon('heroicon-m-truck')
                ->color($ordersToPrepare ? 'warning' : 'gray')
                ->url(OrderResource::getUrl()),
            Stat::make('Messages non lus', $newMessages)
                ->descriptionIcon('heroicon-m-envelope')
                ->description($newMessages ? 'À traiter dans la boîte de réception' : 'Boîte de réception vide')
                ->color($newMessages ? 'warning' : 'gray')
                ->url(ContactMessageResource::getUrl()),
            Stat::make('Membres actifs', User::where('status', 'actif')->count())
                ->descriptionIcon('heroicon-m-users')
                ->description(User::where('created_at', '>=', now()->subDays(30))->count().' inscrits ces 30 derniers jours')
                ->url(UserResource::getUrl()),
            Stat::make('Formations publiées', Formation::published()->count().' / '.Formation::count())
                ->descriptionIcon('heroicon-m-academic-cap')
                ->description('Publiées / total')
                ->url(FormationResource::getUrl()),
        ];
    }
}
