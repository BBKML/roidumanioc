<?php

namespace App\Filament\Resources\RegistrationForms\Pages;

use App\Filament\Resources\RegistrationForms\Pages\Concerns\PreviewsRegistrationForm;
use App\Filament\Resources\RegistrationForms\RegistrationFormResource;
use App\Filament\Resources\RegistrationForms\Schemas\RegistrationFormForm;
use App\Filament\Support\ManagesPublicFiles;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditRegistrationForm extends EditRecord
{
    use ManagesPublicFiles;
    use PreviewsRegistrationForm;

    protected static string $resource = RegistrationFormResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->title;
    }

    protected function publicFileFields(): array
    {
        return ['cover_image_path'];
    }

    protected function seedCopyDirectory(): string
    {
        return 'registration-forms';
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return RegistrationFormForm::toItems($this->copySeedImages($data));
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return RegistrationFormForm::toText($data);
    }

    protected function getRedirectUrl(): ?string
    {
        return null;
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->previewAction(),
            Action::make('copyLink')->label('Copier le lien')->icon('heroicon-m-link')->color('gray')
                ->action(function (): void {
                    $this->js('window.navigator.clipboard.writeText('.json_encode($this->getRecord()->publicUrl()).')');
                    Notification::make()->success()->title('Lien copié !')->body($this->getRecord()->publicUrl())->send();
                }),
            Action::make('open')->label('Ouvrir')->icon('heroicon-m-arrow-top-right-on-square')->color('gray')
                ->url(fn (): string => $this->getRecord()->publicUrl(), shouldOpenInNewTab: true),
            RegistrationFormResource::togglePublishAction()->record($this->getRecord())
                ->after(fn () => $this->refreshFormData(['status'])),
        ];
    }
}
