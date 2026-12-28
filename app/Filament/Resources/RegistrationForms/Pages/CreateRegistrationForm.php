<?php

namespace App\Filament\Resources\RegistrationForms\Pages;

use App\Filament\Resources\RegistrationForms\Pages\Concerns\PreviewsRegistrationForm;
use App\Filament\Resources\RegistrationForms\RegistrationFormResource;
use App\Filament\Resources\RegistrationForms\Schemas\RegistrationFormForm;
use Filament\Resources\Pages\CreateRecord;

class CreateRegistrationForm extends CreateRecord
{
    use PreviewsRegistrationForm;

    protected static string $resource = RegistrationFormResource::class;

    protected static bool $canCreateAnother = false;

    protected function getHeaderActions(): array
    {
        return [$this->previewAction()];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return RegistrationFormForm::toText($data);
    }

    protected function getRedirectUrl(): string
    {
        return RegistrationFormResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
