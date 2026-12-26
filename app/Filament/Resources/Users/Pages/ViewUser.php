<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Actions\MemberActions;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ViewRecord;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            MemberActions::resetPassword(),
            ActionGroup::make([
                MemberActions::clearDeliveryStrikes(),
                MemberActions::toggleRole(),
                MemberActions::toggleSuspend(),
                MemberActions::delete()->after(fn () => $this->redirect(UserResource::getUrl())),
            ])->label('Plus')->button()->color('gray'),
        ];
    }
}
