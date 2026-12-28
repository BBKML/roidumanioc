<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Events\EventResource;
use App\Filament\Support\ManagesPublicFiles;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEvent extends EditRecord
{
    use ManagesPublicFiles;

    protected static string $resource = EventResource::class;

    protected function publicFileFields(): array
    {
        return EventResource::FILE_FIELDS;
    }

    protected function seedCopyDirectory(): string
    {
        return 'events';
    }

    protected function getRedirectUrl(): string
    {
        return EventResource::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Supprimer')
                ->after(fn () => ManagesPublicFiles::deletePublicFiles($this->getRecord(), EventResource::FILE_FIELDS)),
        ];
    }
}
