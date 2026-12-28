<?php

namespace App\Filament\Resources\Conversations\Pages;

use App\Filament\Espace\Pages\ConnectionRequestDetail;
use App\Filament\Resources\Conversations\ConversationResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewConversation extends ViewRecord
{
    protected static string $resource = ConversationResource::class;

    public function getTitle(): string
    {
        return 'Conversation — '.($this->getRecord()->connectionRequest?->productLabel() ?? '');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('request')->label('Ouvrir la demande')->icon('heroicon-m-arrow-top-right-on-square')->color('gray')
                ->url(fn (): string => ConnectionRequestDetail::getUrl(['connectionRequest' => $this->getRecord()->connection_request_id])),
        ];
    }
}
