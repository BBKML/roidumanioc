<?php

namespace App\Filament\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Hygiène des fichiers du disque `public` pour les pages d'édition Filament (EditRecord) :
 *
 *  - les données d'exemple pointent vers une photo livrée avec le site (`img/...`), pas un
 *    fichier du disque : le champ d'upload ne la trouverait pas et l'effacerait au premier
 *    enregistrement. `copySeedImages()` la recopie sur le disque pour qu'elle reste en place ;
 *  - un fichier remplacé ou retiré ne doit jamais rester orphelin : `afterSave()` supprime
 *    l'ancien (jamais une photo `img/` livrée avec le site).
 *
 * La page déclare ses champs fichiers via `publicFileFields()` et le dossier de copie via
 * `seedCopyDirectory()`.
 */
trait ManagesPublicFiles
{
    /** @var array<string, ?string> */
    private array $previousFiles = [];

    /** @return list<string> */
    abstract protected function publicFileFields(): array;

    abstract protected function seedCopyDirectory(): string;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $this->copySeedImages($data);
    }

    protected function copySeedImages(array $data): array
    {
        foreach ($this->publicFileFields() as $field) {
            $path = $data[$field] ?? null;

            if (is_string($path) && str_starts_with($path, 'img/') && is_file(public_path($path))) {
                // Nom propre à l'enregistrement : deux éléments d'exemple peuvent partager la même photo.
                $copy = $this->seedCopyDirectory().'/seed-'.$this->getRecord()->getKey().'-'.basename($path);
                if (! Storage::disk('public')->exists($copy)) {
                    Storage::disk('public')->put($copy, file_get_contents(public_path($path)));
                }
                $data[$field] = $copy;
            }
        }

        return $data;
    }

    protected function beforeSave(): void
    {
        foreach ($this->publicFileFields() as $field) {
            $this->previousFiles[$field] = $this->getRecord()->getOriginal($field);
        }
    }

    protected function afterSave(): void
    {
        foreach ($this->publicFileFields() as $field) {
            $old = $this->previousFiles[$field] ?? null;

            if ($old && $old !== $this->getRecord()->{$field} && ! str_starts_with($old, 'img/')) {
                Storage::disk('public')->delete($old);
            }
        }
    }

    /** À appeler à la suppression définitive d'un enregistrement (actions de suppression). */
    public static function deletePublicFiles(Model $record, array $fields): void
    {
        foreach ($fields as $field) {
            $path = $record->{$field};
            if (is_string($path) && $path !== '' && ! str_starts_with($path, 'img/')) {
                Storage::disk('public')->delete($path);
            }
        }
    }
}
