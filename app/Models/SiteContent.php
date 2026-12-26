<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

class SiteContent extends Model
{
    protected $fillable = ['key', 'label', 'data', 'position'];

    /**
     * Champs CMS pré-remplis depuis les fichiers de langue, en français ET en anglais
     * (`bilingualFromLang()`) : bandeaux et boutons des pages dont le texte vivait jusque-là
     * dans `lang/` ou en dur dans les vues. Lu par le seeder et par la migration qui a créé
     * ces champs ; la vue garde la même clé de langue en secours si le champ est vidé.
     */
    public const LANG_DEFAULTS = [
        'formations_page' => [
            'button1' => 'site.pages.formations_catalogue_button',
            'button2' => 'site.pages.formations_events_button',
        ],
        'communaute_page' => [
            'button1' => 'site.pages.community_join_button',
            'button2' => 'site.pages.community_testimonials_button',
            'partners_title' => 'site.pages.community_partners_title',
            'testimonials_eyebrow' => 'site.pages.community_testimonials_eyebrow',
            'testimonials_title' => 'site.pages.community_testimonials_title',
            'testimonials_lead' => 'site.pages.community_testimonials_lead',
        ],
        'evenements_section' => [
            'button1' => 'site.pages.events_list_button',
            'button2' => 'site.pages.events_contact_button',
        ],
        'fondateur' => [
            'button' => 'site.founder.formations_button',
        ],
        'contact' => [
            'eyebrow' => 'site.contact.eyebrow',
            'title' => 'site.contact.heading',
            'lead' => 'site.contact.lead',
        ],
        'legal' => [
            'notice_title' => 'site.legal.notice_title',
            'privacy_title' => 'site.legal.privacy_title',
            'charter_title' => 'site.legal.charter_title',
        ],
        'erreurs' => [
            'not_found_title' => 'site.errors.not_found_title',
            'not_found_lead' => 'site.errors.not_found_lead',
            'forbidden_title' => 'site.errors.forbidden_title',
            'forbidden_lead' => 'site.errors.forbidden_lead',
            'expired_title' => 'site.errors.expired_title',
            'expired_lead' => 'site.errors.expired_lead',
            'too_many_title' => 'site.errors.too_many_title',
            'too_many_lead' => 'site.errors.too_many_lead',
        ],
    ];

    /** Types de champ localisables (texte bilingue fr/en) — le champ "image" ne l'est pas. */
    private const LOCALIZABLE_TYPES = ['text', 'textarea', 'html', 'list'];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'position' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }

    private static function flushCache(): void
    {
        foreach (config('locales.supported') as $locale) {
            Cache::forget("site_content.$locale");
        }
    }

    private static function schema(): array
    {
        return require app_path('Livewire/Admin/content-sections.php');
    }

    /**
     * Tout le contenu du site sous forme de tableau [key => data], résolu dans la langue
     * courante (avec repli sur le français si la traduction anglaise est vide), mis en cache
     * séparément par langue.
     */
    public static function payload(): array
    {
        $locale = in_array(app()->getLocale(), config('locales.supported'), true)
            ? app()->getLocale()
            : config('locales.default');

        return Cache::rememberForever("site_content.$locale", function () use ($locale) {
            $schema = static::schema();

            return static::query()
                ->orderBy('position')
                ->get()
                ->mapWithKeys(function (self $s) use ($schema, $locale) {
                    $sectionSchema = $schema[$s->key] ?? null;
                    $data = $sectionSchema ? static::localizeSection($s->data ?? [], $sectionSchema, $locale) : $s->data;

                    return [$s->key => $data];
                })
                ->all();
        });
    }

    public static function section(string $key, mixed $default = null): mixed
    {
        return static::payload()[$key] ?? $default;
    }

    /**
     * Parcourt les champs "localisables" d'une section (texte/textarea/html/liste, y compris
     * dans un éventuel repeater) et leur applique $fn(valeur, type). Les champs "image" et les
     * clés absentes ne sont pas touchés.
     */
    private static function mapLocalizableFields(array $data, array $sectionSchema, callable $fn): array
    {
        foreach ($sectionSchema['fields'] ?? [] as [$name, $type]) {
            if (! in_array($type, self::LOCALIZABLE_TYPES, true) || ! Arr::has($data, $name)) {
                continue;
            }
            Arr::set($data, $name, $fn(Arr::get($data, $name), $type));
        }

        if (isset($sectionSchema['repeater'])) {
            $rep = $sectionSchema['repeater'];
            $items = Arr::get($data, $rep['path'], []);

            foreach ($items as $i => $item) {
                if (! is_array($item)) {
                    continue;
                }
                foreach ($rep['fields'] as [$name, $type]) {
                    if (! in_array($type, self::LOCALIZABLE_TYPES, true) || ! array_key_exists($name, $item)) {
                        continue;
                    }
                    $item[$name] = $fn($item[$name], $type);
                }
                $items[$i] = $item;
            }

            Arr::set($data, $rep['path'], $items);
        }

        return $data;
    }

    /** Donnée brute bilingue (['fr' => …, 'en' => …]) -> valeur pour $locale, repli sur le français. */
    public static function localizeSection(array $data, array $sectionSchema, string $locale): array
    {
        return static::mapLocalizableFields($data, $sectionSchema, function ($value, $type) use ($locale) {
            if (! is_array($value) || (! array_key_exists('fr', $value) && ! array_key_exists('en', $value))) {
                return $value;
            }

            $resolved = $value[$locale] ?? null;

            return filled($resolved) ? $resolved : ($value['fr'] ?? ($type === 'list' ? [] : ''));
        });
    }

    /**
     * Texte par défaut tiré des fichiers de langue, sous forme bilingue `{fr, en}` — pour
     * pré-remplir un champ CMS avec ce que le site affichait déjà dans les deux langues (seeder,
     * migrations de contenu). Les entités (`&nbsp;`) sont décodées : un champ CMS est affiché
     * échappé, jamais comme du HTML.
     */
    public static function bilingualFromLang(string $langKey): array
    {
        $text = fn (string $locale) => html_entity_decode(trans($langKey, [], $locale), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return ['fr' => $text('fr'), 'en' => $text('en')];
    }

    /** Valeur "à plat" (une seule langue, ex. les données de départ du seeder) -> forme bilingue. */
    public static function wrapMonolingual(array $data, string $key): array
    {
        $sectionSchema = static::schema()[$key] ?? null;

        if (! $sectionSchema) {
            return $data;
        }

        return static::mapLocalizableFields($data, $sectionSchema, fn ($value, $type) => [
            'fr' => $value ?? ($type === 'list' ? [] : ''),
            'en' => $type === 'list' ? [] : '',
        ]);
    }
}
