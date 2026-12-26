<?php

namespace App\Filament\Resources\RegistrationLeads\Pages;

use App\Filament\Resources\RegistrationLeads\Actions\RegistrationLeadActions;
use App\Filament\Resources\RegistrationLeads\RegistrationLeadResource;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ViewRecord;

class ViewRegistrationLead extends ViewRecord
{
    protected static string $resource = RegistrationLeadResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->fullName();
    }

    protected function getHeaderActions(): array
    {
        return [
            RegistrationLeadActions::whatsapp(),
            RegistrationLeadActions::markContacted(),
            RegistrationLeadActions::markEnrolled(),
            RegistrationLeadActions::note(),
            ActionGroup::make([
                RegistrationLeadActions::email(),
                RegistrationLeadActions::markAbandoned(),
                RegistrationLeadActions::reopen(),
                RegistrationLeadActions::delete()->successRedirectUrl(RegistrationLeadResource::getUrl()),
            ])->label('Plus')->button()->color('gray'),
        ];
    }
}
