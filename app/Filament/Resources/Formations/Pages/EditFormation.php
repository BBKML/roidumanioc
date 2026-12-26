<?php

namespace App\Filament\Resources\Formations\Pages;

use App\Filament\Resources\Formations\FormationResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;

class EditFormation extends EditRecord
{
    protected static string $resource = FormationResource::class;

    protected static ?string $navigationLabel = 'Paramètres du cours';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    public function getTitle(): string
    {
        return $this->getRecord()->title;
    }

    /**
     * Les formations d'exemple pointent vers une photo livrée avec le site (`img/...`), pas un
     * fichier du disque `public` : le champ d'upload ne la trouverait pas et l'effacerait au
     * premier enregistrement. On la recopie sur le disque pour qu'elle reste en place.
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $path = $data['image_path'] ?? null;

        if (is_string($path) && str_starts_with($path, 'img/') && is_file(public_path($path))) {
            // Nom propre à la formation : deux formations d'exemple peuvent partager la même photo.
            $copy = 'formations/seed-'.$this->getRecord()->getKey().'-'.basename($path);
            if (! Storage::disk('public')->exists($copy)) {
                Storage::disk('public')->put($copy, file_get_contents(public_path($path)));
            }
            $data['image_path'] = $copy;
        }

        return $data;
    }

    private const FILE_FIELDS = ['image_path', 'instructor_avatar_path'];

    /** @var array<string, ?string> */
    private array $previousFiles = [];

    protected function beforeSave(): void
    {
        foreach (self::FILE_FIELDS as $field) {
            $this->previousFiles[$field] = $this->getRecord()->getOriginal($field);
        }
    }

    /** Un fichier remplacé ou retiré ne doit pas rester orphelin sur le disque. */
    protected function afterSave(): void
    {
        foreach (self::FILE_FIELDS as $field) {
            $old = $this->previousFiles[$field] ?? null;

            if ($old && $old !== $this->getRecord()->{$field} && ! str_starts_with($old, 'img/')) {
                Storage::disk('public')->delete($old);
            }
        }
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
