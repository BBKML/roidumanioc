<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\Actions\ContactMessageActions;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ViewRecord;

class ViewContactMessage extends ViewRecord
{
    protected static string $resource = ContactMessageResource::class;

    /** Ouvrir un message le marque « lu » (même règle que l'ancienne boîte de réception). */
    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->record->markRead();
    }

    protected function getHeaderActions(): array
    {
        return [
            ContactMessageActions::reply(),
            ContactMessageActions::whatsapp(),
            ContactMessageActions::note(),
            ActionGroup::make([
                ContactMessageActions::markHandled(),
                ContactMessageActions::markSpam(),
                ContactMessageActions::reopen(),
                ContactMessageActions::delete()->successRedirectUrl(ContactMessageResource::getUrl()),
            ])->label('Plus')->button()->color('gray'),
        ];
    }
}
