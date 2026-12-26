<?php

namespace App\Filament\Resources\Formations\Pages;

use App\Filament\Resources\Formations\FormationResource;
use App\Filament\Support\ManagesPublicFiles;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditFormation extends EditRecord
{
    use ManagesPublicFiles;

    protected static string $resource = FormationResource::class;

    protected static ?string $navigationLabel = 'Paramètres du cours';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    public function getTitle(): string
    {
        return $this->getRecord()->title;
    }

    protected function publicFileFields(): array
    {
        return ['image_path', 'instructor_avatar_path'];
    }

    protected function seedCopyDirectory(): string
    {
        return 'formations';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('curriculum')->label('Programme')->icon('heroicon-m-queue-list')
                ->url(fn (): string => FormationResource::getUrl('curriculum', ['record' => $this->getRecord()])),
            Action::make('salesPage')->label('Page de vente')->icon('heroicon-m-arrow-top-right-on-square')->color('gray')
                ->url(fn (): string => route('formations.show', $this->getRecord()), shouldOpenInNewTab: true),
            DeleteAction::make()->label('Corbeille'),
            RestoreAction::make(),
        ];
    }
}
