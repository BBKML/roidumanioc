<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Enums\PaymentStatus;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    protected ?string $subheading = 'Un contrôle automatique compare le montant déclaré et la capture aux données attendues et signale les réutilisations. Confirmer débloque automatiquement la formation ou la commande.';

    public function getTabs(): array
    {
        return [
            'a_verifier' => Tab::make('À vérifier')
                ->icon('heroicon-m-clock')
                ->badge(Payment::toVerify()->count() ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', PaymentStatus::AVerifier)),
            'confirme' => Tab::make('Confirmés')
                ->icon('heroicon-m-check-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', PaymentStatus::Confirme)),
            'refuse' => Tab::make('Refusés')
                ->icon('heroicon-m-x-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', PaymentStatus::Refuse)),
            'tous' => Tab::make('Tous'),
        ];
    }
}
