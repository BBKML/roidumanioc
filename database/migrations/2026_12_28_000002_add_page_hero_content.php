<?php

use App\Models\SiteContent;
use Illuminate\Database\Migrations\Migration;

/**
 * Chaque page du site a désormais son bandeau entièrement modifiable dans le back-office
 * (Contenu du site · Pages, une entrée par page) :
 *
 * - `formations_page` / `communaute_page` (nouvelles) : le bandeau des pages /formations et
 *   /communaute vivait dans les sections de l'accueil (`formations_section`, `communaute`) —
 *   leur sur-titre, titre, texte et photo y sont RECOPIÉS tels quels (traduction anglaise
 *   comprise), puis la photo (et le texte de la communauté, que l'accueil n'affiche plus) sont
 *   retirés des sections de l'accueil, qui ne gardent que leurs propres titres ;
 * - `contact` / `erreurs` (nouvelles) : textes jusque-là dans les fichiers de langue ;
 * - boutons de /formations, /communaute, /evenements, /fondateur et titres des pages légales :
 *   jusque-là écrits en dur dans les vues ou les fichiers de langue.
 *
 * Les textes repris des fichiers de langue (SiteContent::LANG_DEFAULTS) sont pré-remplis en
 * français ET en anglais, et seulement si le champ est encore vide : un texte déjà saisi par
 * l'équipe n'est jamais remplacé. Écrit par une instance (`save()`), jamais par
 * `where()->update()`, pour que le cache du site public soit invalidé (SiteContent::booted()).
 */
return new class extends Migration
{
    private const NEW_SECTIONS = [
        'formations_page' => ['label' => 'Page Formations', 'from' => 'formations_section', 'copy' => ['eyebrow', 'title', 'lead', 'image']],
        'communaute_page' => ['label' => 'Page Communauté', 'from' => 'communaute', 'copy' => ['eyebrow', 'title', 'lead', 'image']],
        'contact' => ['label' => 'Page Contact', 'from' => null, 'copy' => []],
        'erreurs' => ['label' => "Pages d'erreur", 'from' => null, 'copy' => []],
    ];

    /** Champs que les sections de l'accueil n'affichent plus (recopiés dans la page). */
    private const MOVED_OUT_OF_HOME = [
        'formations_section' => ['image'],
        'communaute' => ['lead', 'image'],
    ];

    public function up(): void
    {
        foreach (self::NEW_SECTIONS as $key => $definition) {
            if (SiteContent::where('key', $key)->exists()) {
                continue;
            }

            $source = $definition['from'] ? SiteContent::where('key', $definition['from'])->first() : null;

            SiteContent::create([
                'key' => $key,
                'label' => $definition['label'],
                'position' => (int) SiteContent::max('position') + 1,
                'data' => array_intersect_key($source?->data ?? [], array_flip($definition['copy'])),
            ]);
        }

        foreach (self::MOVED_OUT_OF_HOME as $key => $fields) {
            $row = SiteContent::where('key', $key)->first();
            if ($row && array_intersect_key($row->data ?? [], array_flip($fields)) !== []) {
                $row->data = array_diff_key($row->data, array_flip($fields));
                $row->save();
            }
        }

        foreach (SiteContent::LANG_DEFAULTS as $key => $fields) {
            $row = SiteContent::where('key', $key)->first();
            if (! $row) {
                continue;
            }

            $data = $row->data ?? [];
            $changed = false;
            foreach ($fields as $field => $langKey) {
                if (blank(data_get($data, $field.'.fr'))) {
                    $data[$field] = SiteContent::bilingualFromLang($langKey);
                    $changed = true;
                }
            }

            if ($changed) {
                $row->data = $data;
                $row->save();
            }
        }
    }

    public function down(): void
    {
        // Rend aux sections de l'accueil ce qui en avait été retiré, puis supprime les
        // sections créées. Les boutons/titres ajoutés aux sections existantes restent (sans
        // effet sur l'ancien code, qui ne les lisait pas).
        foreach (self::MOVED_OUT_OF_HOME as $key => $fields) {
            $row = SiteContent::where('key', $key)->first();
            $page = SiteContent::where('key', $key === 'communaute' ? 'communaute_page' : 'formations_page')->first();
            if ($row && $page) {
                $row->data = array_merge($row->data ?? [], array_intersect_key($page->data ?? [], array_flip($fields)));
                $row->save();
            }
        }

        foreach (array_keys(self::NEW_SECTIONS) as $key) {
            SiteContent::where('key', $key)->first()?->delete();
        }
    }
};
