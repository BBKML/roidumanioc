<?php

namespace App\Filament\Resources\CropOrders\Pages;

use App\Enums\CropOrderStatus;
use App\Filament\Resources\CropOrders\CropOrderResource;
use App\Models\CropOrder;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCropOrders extends ListRecords
{
    protected static string $resource = CropOrderResource::class;

    public function getTabs(): array
    {
        $tabs = [
            'tous' => Tab::make('Toutes'),
            'litige' => Tab::make('Litiges')
                ->icon('heroicon-m-exclamation-triangle')
                ->badge(CropOrder::where('status', CropOrderStatus::Litige)->count() ?: null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', CropOrderStatus::Litige)),
        ];

        foreach (CropOrderStatus::cases() as $status) {
            if ($status === CropOrderStatus::Litige) {
                continue;
            }
            $tabs[$status->value] = Tab::make($status->label())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tabs;
    }
}
