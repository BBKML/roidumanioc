<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Contenu du site (CMS) : une ligne par bloc de la vitrine.
 *
 *  - `kind` = `section` (bloc prévu par le site, schéma dans content-sections.php) ou `bloc`
 *    (bloc libre ajouté depuis le back-office, schéma : blockSchema(), clé `bloc-…`) ;
 *  - `page` = page du site où vit le bloc (PAGES) ; `position` = ordre dans la liste du
 *    back-office — sur l'accueil, c'est aussi l'ordre de la page (homeLayout()) ;
 *  - `is_visible` = affiché sur le site (seuls les blocs « masquables » peuvent être
 *    masqués : garde-fou dans booted()) ; `placement` = emplacement d'un bloc libre sur une
 *    page autre que l'accueil (`top` sous le bandeau, `bottom` en bas de page).
 */
class SiteContent extends Model
{
    protected $fillable = ['key', 'label', 'data', 'position', 'page', 'kind', 'is_visible', 'placement'];

    public const KIND_SECTION = 'section';

    public const KIND_BLOCK = 'bloc';

    /** Pages du site, dans l'ordre du menu (libellés du back-office). */
    public const PAGES = [
        'home' => 'Accueil',
        'formations' => 'Formations',
        'marche' => 'Le Marché',
        'produits' => 'Le Marché · Produits',
        'producteurs' => 'Le Marché · Producteurs',
        'besoins' => 'Le Marché · Besoins des acheteurs',
        'boutique' => 'Boutique officielle',
        'communaute' => 'Communauté',
        'evenements' => 'Événements',
        'placali' => 'Placali du Roi',
        'fondateur' => 'Le fondateur',
        'contact' => 'Contact',
        'legal' => 'Textes légaux',
        'general' => 'Tout le site',
    ];

    /** Pages qui peuvent recevoir un bloc libre => route qui les affiche. */
    public const BLOCK_PAGES = [
        'home' => 'home',
        'formations' => 'formations.index',
        'produits' => 'products.index',
        'producteurs' => 'producers.index',
        'besoins' => 'needs.index',
        'boutique' => 'marketplace.index',
        'communaute' => 'communaute.show',
        'evenements' => 'events.index',
        'placali' => 'placali.show',
        'fondateur' => 'fondateur.show',
        'contact' => 'contact',
    ];

    /** Emplacements d'un bloc libre sur une page autre que l'accueil. */
    public const PLACEMENTS = [
        'top' => 'Juste sous le bandeau de la page',
        'bottom' => 'En bas de la page',
    ];

    /** Pages proposées comme destination d'un lien (cartes de l'accueil, boutons de bloc). */
    public const LINK_TARGETS = [
        'formations.index' => 'Formations',
        'products.index' => 'Le Marché — produits',
        'producers.index' => 'Le Marché — producteurs',
        'needs.index' => 'Le Marché — besoins des acheteurs',
        'marketplace.index' => 'Boutique officielle',
        'placali.show' => 'Placali du Roi',
        'communaute.show' => 'Communauté',
        'events.index' => 'Événements',
        'fondateur.show' => 'Le fondateur',
        'contact' => 'Contact',
        'register' => 'Créer un compte',
    ];

    /** Choix « Autre adresse » d'un champ `link` qui l'autorise : l'adresse vient du champ `…_url`. */
    public const LINK_OTHER = 'other';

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

    /**
     * Adresse lisible dans le back-office (/admin/contenu/hero, /admin/contenu/bloc-…) : sans
     * ça, les liens « Modifier » de la liste pointaient vers l'identifiant numérique, que la
     * page d'édition (liée par `key`) ne trouvait pas.
     */
    public function getRouteKeyName(): string
    {
        return 'key';
    }

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'position' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Garde-fou : un bandeau de page, l'en-tête, le pied de page ou un réglage du site
        // ne peut jamais être masqué, quel que soit le chemin qui l'enregistre.
        // (Seule une valeur « masqué » explicite est corrigée : une ligne écrite par une
        // ancienne migration, avant que la colonne existe, ne doit pas la recevoir.)
        static::saving(function (self $row) {
            if ($row->is_visible === false && ! $row->isHideable()) {
                $row->is_visible = true;
            }
        });
        static::saved(fn () => static::forgetCache());
        static::deleted(fn () => static::forgetCache());
    }

    /**
     * Vide le cache du site public. Appelé par les events du modèle — et à la main après une
     * écriture de masse (réordonnancement de la liste du back-office), qui ne les déclenche pas.
     */
    public static function forgetCache(): void
    {
        foreach (config('locales.supported') as $locale) {
            Cache::forget("site_content.$locale");
        }
        Cache::forget('site_content.layout');
    }

    private static function schema(): array
    {
        return require app_path('Livewire/Admin/content-sections.php');
    }

    public function isBlock(): bool
    {
        return $this->kind === self::KIND_BLOCK;
    }

    /** Peut être masqué du site : un bloc libre, ou une section marquée `hideable`. */
    public function isHideable(): bool
    {
        return $this->isBlock() || ! empty(static::schema()[$this->key]['hideable']);
    }

    /** Schéma d'édition d'une ligne : celui de sa section, ou celui des blocs libres. */
    public static function schemaFor(string $key, ?string $kind = null): ?array
    {
        if ($kind === self::KIND_BLOCK || str_starts_with($key, 'bloc-')) {
            return static::blockSchema();
        }

        return static::schema()[$key] ?? null;
    }

    /**
     * Schéma d'un bloc libre (« Ajouter un bloc » dans le back-office) : un bloc de contenu
     * simple — titre, texte, photo, bouton — dans le style du site.
     */
    public static function blockSchema(): array
    {
        return [
            'label' => 'Bloc ajouté',
            'hint' => 'bloc libre ajouté depuis le back-office : sur-titre, titre, texte, photo et bouton',
            'fields' => [
                ['eyebrow', 'text', 'Sur-titre (petit texte au-dessus du titre, facultatif)'],
                ['title', 'text', 'Titre'],
                ['text', 'html', 'Texte', ['editor' => 'rich', 'max' => 6000]],
                ['image', 'image', 'Photo (facultative)'],
                ['image_side', 'select', 'Place de la photo', ['options' => ['right' => 'À droite du texte', 'left' => 'À gauche du texte'], 'default' => 'right']],
                ['style', 'select', 'Fond du bloc', ['options' => ['light' => 'Clair', 'tint' => 'Crème', 'dark' => 'Vert foncé'], 'default' => 'light']],
                ['button', 'text', 'Texte du bouton (facultatif — sans texte, pas de bouton)'],
                ['button_link', 'link', 'Le bouton mène à…', ['other' => true]],
                ['button_url', 'url', 'Autre adresse', ['when' => 'button_link']],
            ],
        ];
    }

    public static function newBlockKey(): string
    {
        return 'bloc-'.Str::lower(Str::random(10));
    }

    /**
     * Position par défaut d'une section : l'ordre du schéma, page par page (l'accueil d'abord,
     * puis les pages dans l'ordre du menu, puis les réglages généraux).
     */
    public static function defaultPosition(string $key): int
    {
        static $order;

        if ($order === null) {
            $schema = static::schema();
            $pages = array_flip(array_keys(self::PAGES));
            $keys = array_keys($schema);
            $index = array_flip($keys);
            usort($keys, fn (string $a, string $b) => [$pages[$schema[$a]['page'] ?? 'general'] ?? 99, $index[$a]]
                <=> [$pages[$schema[$b]['page'] ?? 'general'] ?? 99, $index[$b]]);
            $order = array_flip($keys);
        }

        return isset($order[$key]) ? ($order[$key] + 1) * 10 : 10000;
    }

    /** Page d'une section d'après le schéma. */
    public static function defaultPage(string $key): string
    {
        return static::schema()[$key]['page'] ?? 'general';
    }

    /**
     * Crée un bloc libre (« Ajouter un bloc » du back-office). Sur l'accueil, il prend place
     * juste avant l'appel à l'action du bas de page ; ailleurs, après les blocs déjà présents
     * sur la page, à l'emplacement choisi.
     *
     * @param  array{fr?: string, en?: string}  $title
     */
    public static function createBlock(string $page, ?string $placement, array $title): self
    {
        abort_unless(isset(self::BLOCK_PAGES[$page]), 422);

        do {
            $key = static::newBlockKey();
        } while (static::query()->where('key', $key)->exists());

        $block = new self;
        $block->fill([
            'key' => $key,
            'label' => 'Bloc ajouté',
            'kind' => self::KIND_BLOCK,
            'page' => $page,
            'placement' => static::placementFor($page, $placement),
            'is_visible' => true,
            'position' => static::nextPositionFor($page),
            'data' => [
                'eyebrow' => ['fr' => '', 'en' => ''],
                'title' => ['fr' => (string) ($title['fr'] ?? ''), 'en' => (string) ($title['en'] ?? '')],
                'text' => ['fr' => '', 'en' => ''],
                'image_side' => 'right',
                'style' => 'light',
            ],
        ]);
        $block->save();

        if ($page === 'home') {
            static::normalizeHomeOrder($block);
        }

        return $block;
    }

    /**
     * Range un bloc libre qui vient de changer de page : à la fin de sa nouvelle page (avant
     * l'appel à l'action sur l'accueil), et referme le trou laissé sur l'accueil s'il en vient.
     */
    public static function moveBlock(self $block, ?string $previousPage): void
    {
        if ($block->page === 'home') {
            static::normalizeHomeOrder($block);
        } else {
            $block->position = static::nextPositionFor($block->page, $block->id);
            $block->save();
        }

        if ($previousPage === 'home' && $block->page !== 'home') {
            static::normalizeHomeOrder();
        }
    }

    /** Emplacement d'un bloc libre : aucun sur l'accueil (c'est l'ordre de la liste qui compte). */
    public static function placementFor(string $page, ?string $placement): ?string
    {
        if ($page === 'home') {
            return null;
        }

        return isset(self::PLACEMENTS[$placement]) ? $placement : 'bottom';
    }

    /** Position qui place un bloc après tous ceux de la page. */
    public static function nextPositionFor(string $page, ?int $exceptId = null): int
    {
        $max = static::query()->where('page', $page)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->max('position');

        return (int) $max + 10;
    }

    /**
     * Renumérote les blocs de l'accueil (10, 20, 30…) dans leur ordre actuel, le bandeau
     * principal toujours en tête — après un glisser-déposer dans la liste du back-office (qui
     * écrit en masse, sans les events du modèle) ou l'ajout d'un bloc. `$beforeCta` = un bloc
     * à ranger juste avant l'appel à l'action du bas de page. Écrit ligne par ligne par
     * l'instance (cache vidé), seulement ce qui change.
     */
    public static function normalizeHomeOrder(?self $beforeCta = null): void
    {
        $rows = static::query()->where('page', 'home')->orderBy('position')->orderBy('id')->get();

        if ($beforeCta) {
            $rows = $rows->reject(fn (self $row) => $row->is($beforeCta))->values();
            $cta = $rows->search(fn (self $row) => $row->key === 'cta');
            $rows->splice($cta === false ? $rows->count() : $cta, 0, [$beforeCta]);
        }

        $hero = $rows->first(fn (self $row) => $row->key === 'hero');
        if ($hero) {
            $rows = $rows->reject(fn (self $row) => $row->is($hero))->prepend($hero)->values();
        }

        foreach ($rows as $i => $row) {
            $position = ($i + 1) * 10;
            if ((int) $row->position !== $position) {
                $row->position = $position;
                $row->save();
            }
        }

        static::forgetCache();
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
            return static::query()
                ->orderBy('position')
                ->get()
                ->mapWithKeys(function (self $s) use ($locale) {
                    $sectionSchema = static::schemaFor($s->key, $s->kind);
                    $data = $sectionSchema
                        ? static::withoutHiddenItems(static::localizeSection($s->data ?? [], $sectionSchema, $locale), $sectionSchema)
                        : $s->data;

                    return [$s->key => $data];
                })
                ->all();
        });
    }

    /** Retire les éléments de liste masqués (case « Affiché sur le site » décochée). */
    private static function withoutHiddenItems(array $data, array $sectionSchema): array
    {
        $path = $sectionSchema['repeater']['path'] ?? null;
        if (! $path || ! is_array($items = Arr::get($data, $path))) {
            return $data;
        }

        Arr::set($data, $path, array_values(array_filter(
            $items,
            fn ($item) => ! is_array($item) || ($item['visible'] ?? true) !== false,
        )));

        return $data;
    }

    /**
     * Disposition des blocs (page, ordre, affiché, emplacement), sans leur contenu — en cache
     * comme le contenu, vidée en même temps.
     *
     * @return list<array{key: string, page: ?string, kind: string, visible: bool, placement: ?string, position: int}>
     */
    public static function layout(): array
    {
        return Cache::rememberForever('site_content.layout', fn () => static::query()
            ->orderBy('position')->orderBy('id')
            ->get(['key', 'page', 'kind', 'is_visible', 'placement', 'position'])
            ->map(fn (self $row) => [
                'key' => $row->key,
                'page' => $row->page,
                'kind' => $row->kind ?: self::KIND_SECTION,
                'visible' => $row->is_visible ?? true,
                'placement' => $row->placement,
                'position' => (int) $row->position,
            ])
            ->all());
    }

    /** Le bloc est-il affiché sur le site ? (vrai par défaut pour un bloc absent de la base). */
    public static function isVisible(string $key): bool
    {
        foreach (static::layout() as $row) {
            if ($row['key'] === $key) {
                return $row['visible'];
            }
        }

        return true;
    }

    /**
     * Blocs de l'accueil à afficher, dans l'ordre choisi dans le back-office — sections du site
     * et blocs libres mêlés. Le bandeau principal n'en fait pas partie : il reste toujours en
     * haut de la page. Une section de l'accueil absente de la base (installation neuve) garde
     * sa place par défaut.
     *
     * @return list<array{key: string, kind: string}>
     */
    public static function homeLayout(): array
    {
        $rows = collect(static::layout())->where('page', 'home')->keyBy('key');

        foreach (static::schema() as $key => $section) {
            if (($section['page'] ?? null) === 'home' && ! $rows->has($key)) {
                $rows->put($key, ['key' => $key, 'page' => 'home', 'kind' => self::KIND_SECTION, 'visible' => true, 'placement' => null, 'position' => static::defaultPosition($key)]);
            }
        }

        return $rows
            ->reject(fn (array $row) => $row['key'] === 'hero' || ! $row['visible'])
            ->sortBy('position')
            ->map(fn (array $row) => ['key' => $row['key'], 'kind' => $row['kind']])
            ->values()
            ->all();
    }

    /**
     * Blocs libres affichés sur une page (autre que l'accueil) à un emplacement donné, avec
     * leur contenu dans la langue courante.
     *
     * @return list<array{key: string, data: array}>
     */
    public static function blocksFor(string $page, string $placement = 'bottom'): array
    {
        $blocks = collect(static::layout())->filter(fn (array $row) => $row['kind'] === self::KIND_BLOCK
            && $row['page'] === $page && $row['visible'] && ($row['placement'] ?: 'bottom') === $placement);

        if ($blocks->isEmpty()) {
            return [];
        }

        $payload = static::payload();

        return $blocks->map(fn (array $row) => ['key' => $row['key'], 'data' => $payload[$row['key']] ?? []])->values()->all();
    }

    /**
     * Adresse d'un lien choisi dans le back-office : une page du site (LINK_TARGETS) ou, pour
     * « Autre adresse », l'adresse saisie — seulement « /chemin » ou « http(s)://… », jamais
     * autre chose (pas de javascript:, pas de //autre-site sans protocole).
     */
    public static function linkUrl(?string $target, ?string $customUrl = null): ?string
    {
        if ($target === self::LINK_OTHER) {
            return static::safeUrl($customUrl);
        }

        return $target && isset(self::LINK_TARGETS[$target]) && Route::has($target) ? route($target) : null;
    }

    public static function safeUrl(?string $url): ?string
    {
        $url = trim((string) $url);

        return preg_match('#^(https?://[^\s<>"]+|/(?!/)[^\s<>"]*)$#i', $url) ? $url : null;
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

            if ($type === 'list') {
                return static::localizeList($value, $locale);
            }

            $resolved = $value[$locale] ?? null;

            return filled($resolved) ? $resolved : ($value['fr'] ?? '');
        });
    }

    /**
     * Liste bilingue -> liste de la langue demandée, élément par élément : une ligne non
     * traduite reprend la ligne française au même rang ; une liste anglaise vide reprend
     * toute la liste française.
     */
    private static function localizeList(array $value, string $locale): array
    {
        $fr = is_array($value['fr'] ?? null) ? array_values($value['fr']) : [];
        $own = is_array($value[$locale] ?? null) ? array_values($value[$locale]) : [];

        if (! array_filter($own, 'filled')) {
            return $fr;
        }

        $out = [];
        for ($i = 0, $n = max(count($own), count($fr)); $i < $n; $i++) {
            $out[] = filled($own[$i] ?? null) ? $own[$i] : ($fr[$i] ?? null);
        }

        return array_values(array_filter($out, 'filled'));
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
        $sectionSchema = static::schemaFor($key);

        if (! $sectionSchema) {
            return $data;
        }

        return static::mapLocalizableFields($data, $sectionSchema, fn ($value, $type) => [
            'fr' => $value ?? ($type === 'list' ? [] : ''),
            'en' => $type === 'list' ? [] : '',
        ]);
    }
}
