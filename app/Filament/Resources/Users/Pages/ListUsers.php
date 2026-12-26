<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Filament\Resources\Users\Actions\MemberActions;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [MemberActions::create()];
    }

    public function getTabs(): array
    {
        return [
            'tous' => Tab::make('Tous')->badge(User::count()),
            'apprenant' => Tab::make('Apprenants')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('role', UserRole::Apprenant)),
            'admin' => Tab::make('Administrateurs')
                ->badge(User::where('role', UserRole::Admin)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('role', UserRole::Admin)),
            'suspendu' => Tab::make('Suspendus')
                ->badge(User::where('status', UserStatus::Suspendu)->count() ?: null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', UserStatus::Suspendu)),
        ];
    }
}
