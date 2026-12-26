<?php

namespace App\Filament\Resources\SiteContents\Pages;

use App\Filament\Resources\SiteContents\SiteContentResource;
use App\Models\SiteContent;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Édition d'une section du site. Fait le pont entre la forme stockée (cf.
 * SiteContentResource) et les champs Filament :
 *
 *  - images : `src` est stocké avec son préfixe public (`storage/site-content/x.jpg`) ou
 *    pointe vers une photo livrée avec le site (`img/x.jpg`). Le champ d'upload attend un
 *    chemin relatif au disque `public` : on retire `storage/` au remplissage, on recopie une
 *    photo `img/` sur le disque (sinon le champ ne la trouverait pas et la viderait), et on
 *    remet le préfixe à l'enregistrement ;
 *  - HTML : nettoyé (`Str::sanitizeHtml`) avant stockage, il est affiché brut sur le site ;
 *  - fusion : seuls les champs du schéma sont réécrits, toute autre clé déjà stockée est
 *    conservée ;
 *  - l'enregistrement passe par l'instance du modèle (`update()`), jamais par une requête
 *    de masse : c'est ce qui invalide le cache du site public (`SiteContent::booted()`).
 */
class EditSiteContent extends EditRecord
{
    protected static string $resource = SiteContentResource::class;

    /** @var list<string> chemins `storage/...` présents avant l'enregistrement */
    private array $previousImages = [];

    public function getTitle(): string
    {
        return SiteContentResource::sectionFor($this->getRecord())['label'] ?? $this->getRecord()->label;
    }

    public function getSubheading(): ?string
    {
        $hint = SiteContentResource::sectionFor($this->getRecord())['hint'] ?? null;

        return $hint ? Str::ucfirst($hint).'. Chaque enregistrement met le site à jour immédiatement.' : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('site')->label('Voir sur le site')->icon('heroicon-m-arrow-top-right-on-square')->color('gray')
                ->url(fn (): ?string => SiteContentResource::previewUrlFor($this->getRecord()), shouldOpenInNewTab: true)
                ->visible(fn (): bool => SiteContentResource::previewUrlFor($this->getRecord()) !== null),
        ];
    }

    protected function getRedirectUrl(): ?string
    {
        return null; // on reste sur la section après enregistrement
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Section enregistrée — le site est à jour.';
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['data'] = $this->mapImages($data['data'] ?? [], function (?string $src, string $path): ?string {
            if (! is_string($src) || $src === '') {
                return null;
            }

            if (str_starts_with($src, 'storage/')) {
                return Str::after($src, 'storage/');
            }

            if (str_starts_with($src, 'img/') && is_file(public_path($src))) {
                $copy = 'site-content/seed-'.$this->getRecord()->key.'-'.Str::slug(str_replace('.', '-', $path)).'-'.basename($src);
                if (! Storage::disk('public')->exists($copy)) {
                    Storage::disk('public')->put($copy, file_get_contents(public_path($src)));
                }

                return $copy;
            }

            return $src;
        });

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $section = SiteContentResource::sectionFor($this->getRecord()) ?? ['fields' => []];
        $form = $data['data'] ?? [];

        $form = $this->mapImages($form, fn (?string $src): ?string => filled($src) && ! str_starts_with($src, 'img/') && ! str_starts_with($src, 'storage/')
            ? 'storage/'.$src
            : ($src ?: null));

        $form = $this->sanitizeHtml($form, $section);

        // Fusion sur la donnée existante : seuls les champs du schéma sont réécrits.
        $stored = $this->getRecord()->data ?? [];
        foreach ($section['fields'] as $field) {
            if (Arr::has($form, $field[0])) {
                $stored[$field[0]] = $form[$field[0]];
            }
        }
        if (isset($section['repeater']) && array_key_exists($section['repeater']['path'], $form)) {
            $path = $section['repeater']['path'];
            $items = array_values($form[$path] ?? []);
            $old = array_values($stored[$path] ?? []);
            $stored[$path] = array_map(fn (array $item, int $i) => array_replace($old[$i] ?? [], $item), $items, array_keys($items));
        }

        return ['data' => $stored];
    }

    protected function beforeSave(): void
    {
        $this->previousImages = $this->storedImages($this->getRecord()->getOriginal('data') ?? []);
    }

    /** Une image remplacée ou retirée ne reste pas orpheline sur le disque. */
    protected function afterSave(): void
    {
        $current = $this->storedImages($this->getRecord()->data ?? []);

        foreach (array_diff($this->previousImages, $current) as $src) {
            Storage::disk('public')->delete(Str::after($src, 'storage/'));
        }
    }

    /**
     * Applique $fn à chaque `src` d'image de la section (champs directs et éléments du
     * répéteur). $fn reçoit la valeur et un chemin lisible (`image`, `cards.0.image`).
     */
    private function mapImages(array $data, callable $fn): array
    {
        $section = SiteContentResource::sectionFor($this->getRecord()) ?? ['fields' => []];

        foreach ($section['fields'] as $field) {
            if ($field[1] === 'image' && array_key_exists($field[0], $data)) {
                $image = is_array($data[$field[0]]) ? $data[$field[0]] : [];
                $image['src'] = $fn($image['src'] ?? null, $field[0]);
                $data[$field[0]] = $image;
            }
        }

        if (isset($section['repeater']) && is_array($data[$section['repeater']['path']] ?? null)) {
            $path = $section['repeater']['path'];
            foreach ($data[$path] as $i => $item) {
                foreach ($section['repeater']['fields'] as $field) {
                    if ($field[1] === 'image' && is_array($item)) {
                        $image = is_array($item[$field[0]] ?? null) ? $item[$field[0]] : [];
                        $image['src'] = $fn($image['src'] ?? null, "$path.$i.{$field[0]}");
                        $data[$path][$i][$field[0]] = $image;
                    }
                }
            }
        }

        return $data;
    }

    private function sanitizeHtml(array $data, array $section): array
    {
        $clean = function (mixed $value): mixed {
            if (! is_array($value)) {
                return $value;
            }

            return array_map(fn ($text) => is_string($text) && $text !== '' ? Str::sanitizeHtml($text) : $text, $value);
        };

        foreach ($section['fields'] as $field) {
            if ($field[1] === 'html' && array_key_exists($field[0], $data)) {
                $data[$field[0]] = $clean($data[$field[0]]);
            }
        }

        if (isset($section['repeater']) && is_array($data[$section['repeater']['path']] ?? null)) {
            $path = $section['repeater']['path'];
            foreach ($data[$path] as $i => $item) {
                foreach ($section['repeater']['fields'] as $field) {
                    if ($field[1] === 'html' && is_array($item) && array_key_exists($field[0], $item)) {
                        $data[$path][$i][$field[0]] = $clean($item[$field[0]]);
                    }
                }
            }
        }

        return $data;
    }

    /** @return list<string> les `src` qui sont des fichiers téléversés (`storage/...`) */
    private function storedImages(array $data): array
    {
        $found = [];
        $this->mapImages($data, function (?string $src) use (&$found): ?string {
            if (is_string($src) && str_starts_with($src, 'storage/')) {
                $found[] = $src;
            }

            return $src;
        });

        return $found;
    }
}
