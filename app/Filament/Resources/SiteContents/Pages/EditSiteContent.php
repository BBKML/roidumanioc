<?php

namespace App\Filament\Resources\SiteContents\Pages;

use App\Filament\Resources\SiteContents\SiteContentResource;
use App\Models\SiteContent;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Édition d'un bloc du site (section prévue par le site ou bloc libre). Fait le pont entre la
 * forme stockée (cf. SiteContentResource) et les champs Filament :
 *
 *  - images : `src` est stocké avec son préfixe public (`storage/site-content/x.jpg`) ou
 *    pointe vers une photo livrée avec le site (`img/x.jpg`). Le champ d'upload attend un
 *    chemin relatif au disque `public` : on retire `storage/` au remplissage, on recopie une
 *    photo `img/` sur le disque (sinon le champ ne la trouverait pas et la viderait), et on
 *    remet le préfixe à l'enregistrement ;
 *  - listes : `{"fr": [...], "en": [...]}` ↔ une ligne par entrée (colonnes Français |
 *    English) ;
 *  - éléments de répéteur : pris tels que le formulaire les rend (ajout, suppression, ordre,
 *    case « Affiché sur le site ») ;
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

    private ?string $previousPage = null;

    private function section(): array
    {
        return SiteContentResource::sectionFor($this->getRecord()) ?? ['fields' => []];
    }

    public function getTitle(): string
    {
        $record = $this->getRecord();

        return $record->isBlock()
            ? 'Bloc : '.SiteContentResource::titleFor($record)
            : ($this->section()['label'] ?? $record->label);
    }

    public function getSubheading(): ?string
    {
        $record = $this->getRecord();

        if ($record->isBlock()) {
            return 'Bloc ajouté sur la page « '.(SiteContent::PAGES[$record->page] ?? $record->page).' ». Chaque enregistrement met le site à jour immédiatement.';
        }

        $hint = $this->section()['hint'] ?? null;

        return $hint ? Str::ucfirst($hint).'. Chaque enregistrement met le site à jour immédiatement.' : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('site')->label('Voir sur le site')->icon('heroicon-m-arrow-top-right-on-square')->color('gray')
                ->url(fn (): ?string => SiteContentResource::previewUrlFor($this->getRecord()), shouldOpenInNewTab: true)
                ->visible(fn (): bool => SiteContentResource::previewUrlFor($this->getRecord()) !== null),
            SiteContentResource::deleteBlockAction(DeleteAction::make()),
        ];
    }

    protected function getRedirectUrl(): ?string
    {
        return null; // on reste sur le bloc après enregistrement
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Enregistré — le site est à jour.';
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $section = $this->section();
        $form = $data['data'] ?? [];

        $form = SiteContentResource::mapImages($form, $section, function (?string $src, string $path): ?string {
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

        $form = $this->eachFieldSet($form, $section, function (array $values, array $fields): array {
            foreach ($fields as $field) {
                [$name, $type] = $field;
                if ($type === 'list') {
                    $values[$name] = self::listToRows($values[$name] ?? []);
                } elseif ($type === 'select' && blank($values[$name] ?? null)) {
                    $values[$name] = $field[3]['default'] ?? null;
                }
            }

            return $values;
        });

        if (isset($section['repeater'])) {
            $path = $section['repeater']['path'];
            $form[$path] = array_map(
                fn ($item) => is_array($item) ? ['visible' => true, ...$item] : $item,
                array_values(is_array($form[$path] ?? null) ? $form[$path] : []),
            );
        }

        $data['data'] = $form;
        $data['is_visible'] = (bool) ($data['is_visible'] ?? true);
        $data['placement'] = $data['placement'] ?? 'bottom';

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();
        $section = $this->section();
        $form = $data['data'] ?? [];

        if (isset($section['repeater'])) {
            $path = $section['repeater']['path'];
            $form[$path] = array_map(
                fn ($item) => is_array($item) ? ['visible' => (bool) ($item['visible'] ?? true)] + $item : $item,
                array_values(is_array($form[$path] ?? null) ? $form[$path] : []),
            );
        }

        $form = SiteContentResource::mapImages($form, $section, fn (?string $src): ?string => filled($src) && ! str_starts_with($src, 'img/') && ! str_starts_with($src, 'storage/')
            ? 'storage/'.$src
            : ($src ?: null));

        $form = $this->eachFieldSet($form, $section, function (array $values, array $fields): array {
            foreach ($fields as [$name, $type]) {
                if ($type === 'list' && array_key_exists($name, $values)) {
                    $values[$name] = self::rowsToList($values[$name]);
                } elseif ($type === 'html' && is_array($values[$name] ?? null)) {
                    $values[$name] = array_map(fn ($text) => is_string($text) && $text !== '' ? Str::sanitizeHtml($text) : $text, $values[$name]);
                } elseif ($type === 'url' && array_key_exists($name, $values)) {
                    $values[$name] = SiteContent::safeUrl($values[$name]);
                }
            }

            return $values;
        });

        // Fusion sur la donnée existante : seuls les champs du schéma sont réécrits.
        $stored = $record->data ?? [];
        foreach ($section['fields'] as $field) {
            if (Arr::has($form, $field[0])) {
                $stored[$field[0]] = $form[$field[0]];
            }
        }
        if (isset($section['repeater']) && array_key_exists($section['repeater']['path'], $form)) {
            $stored[$section['repeater']['path']] = $form[$section['repeater']['path']];
        }

        $out = ['data' => $stored];

        if ($record->isHideable() && array_key_exists('is_visible', $data)) {
            $out['is_visible'] = (bool) $data['is_visible'];
        }

        if ($record->isBlock()) {
            $page = isset(SiteContent::BLOCK_PAGES[$data['page'] ?? null]) ? $data['page'] : $record->page;
            $out['page'] = $page;
            $out['placement'] = SiteContent::placementFor($page, $data['placement'] ?? null);
        }

        return $out;
    }

    protected function beforeSave(): void
    {
        $this->previousImages = SiteContentResource::uploadedImages($this->getRecord()->getOriginal('data') ?? [], $this->section());
        $this->previousPage = $this->getRecord()->getOriginal('page');
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        // Une image remplacée ou retirée ne reste pas orpheline sur le disque.
        $current = SiteContentResource::uploadedImages($record->data ?? [], $this->section());
        foreach (array_diff($this->previousImages, $current) as $src) {
            Storage::disk('public')->delete(Str::after($src, 'storage/'));
        }

        // Un bloc libre qui change de page se range à la fin de sa nouvelle page.
        if ($record->isBlock() && $record->page !== $this->previousPage) {
            SiteContent::moveBlock($record, $this->previousPage);
        }
    }

    /**
     * Applique $fn aux valeurs de la section (avec ses champs), puis à chaque élément du
     * répéteur (avec les champs du répéteur).
     */
    private function eachFieldSet(array $form, array $section, callable $fn): array
    {
        $form = $fn($form, $section['fields'] ?? []);

        if (isset($section['repeater']) && is_array($form[$section['repeater']['path']] ?? null)) {
            $path = $section['repeater']['path'];
            foreach ($form[$path] as $i => $item) {
                if (is_array($item)) {
                    $form[$path][$i] = $fn($item, $section['repeater']['fields']);
                }
            }
        }

        return $form;
    }

    /** `{"fr": [...], "en": [...]}` (ou une liste à plat, ancienne forme) → lignes `{fr, en}`. */
    public static function listToRows(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        if (! array_key_exists('fr', $value) && ! array_key_exists('en', $value)) {
            $value = ['fr' => $value, 'en' => []];
        }

        $fr = array_values(is_array($value['fr'] ?? null) ? $value['fr'] : []);
        $en = array_values(is_array($value['en'] ?? null) ? $value['en'] : []);

        $rows = [];
        for ($i = 0, $n = max(count($fr), count($en)); $i < $n; $i++) {
            $rows[] = ['fr' => (string) ($fr[$i] ?? ''), 'en' => (string) ($en[$i] ?? '')];
        }

        return $rows;
    }

    /**
     * Lignes `{fr, en}` → `{"fr": [...], "en": [...]}` ; une ligne vide des deux côtés est
     * retirée, les deux colonnes restent alignées (la traduction d'une ligne est au même rang).
     * Sans aucune traduction, la liste anglaise est vide : le site reprend la française.
     */
    public static function rowsToList(mixed $rows): array
    {
        $fr = [];
        $en = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            $f = trim((string) ($row['fr'] ?? ''));
            $e = trim((string) ($row['en'] ?? ''));
            if ($f === '' && $e === '') {
                continue;
            }
            $fr[] = $f;
            $en[] = $e;
        }

        return ['fr' => $fr, 'en' => array_filter($en, 'filled') ? $en : []];
    }
}
