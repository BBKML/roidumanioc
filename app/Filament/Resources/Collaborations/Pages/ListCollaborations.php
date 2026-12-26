<?php

namespace App\Filament\Resources\Collaborations\Pages;

use App\Enums\CollaborationStatus;
use App\Filament\Resources\Collaborations\CollaborationResource;
use App\Models\Collaboration;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCollaborations extends ListRecords
{
    protected static string $resource = CollaborationResource::class;

    public function getTabs(): array
    {
        $tabs = [
            'litige' => Tab::make('Litiges')
                ->icon('heroicon-m-exclamation-triangle')
                ->badge(Collaboration::where('status', CollaborationStatus::Litige)->count() ?: null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', CollaborationStatus::Litige)),
            'tous' => Tab::make('Toutes'),
        ];

        foreach (CollaborationStatus::cases() as $status) {
            if ($status === CollaborationStatus::Litige || $status === CollaborationStatus::LivraisonConfirmee) {
                continue; // « livraison confirmée » n'est jamais persisté (cf. CLAUDE.md)
            }
            $tabs[$status->value] = Tab::make($status->label())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tabs;
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'litige';
    }
}
