<?php

namespace App\Filament\Resources\SiteContents;

use App\Filament\Resources\SiteContents\Pages\EditSiteContent;
use App\Filament\Resources\SiteContents\Pages\ListSiteContents;
use App\Models\SiteContent;
use App\Support\Uploads;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * « Contenu du site » : UNE liste de tous les blocs du site (une ligne `site_contents` par
 * bloc), en trois onglets — Accueil, Pages du site, Réglages généraux. Sur chaque ligne :
 * l'interrupteur « Affiché » (retirer un bloc du site sans le perdre), Modifier, Voir sur le
 * site. Sur l'onglet Accueil, les lignes se réordonnent par glisser-déposer : l'ordre de la
 * liste est celui de la page (le bandeau principal reste toujours en haut). « Ajouter un bloc »
 * crée un bloc libre (titre, texte, photo, bouton) sur la page choisie.
 *
 * Le formulaire de chaque bloc est construit à partir du schéma partagé
 * `app/Livewire/Admin/content-sections.php` (le même que lit `SiteContent`) — un bloc libre a
 * son propre schéma, `SiteContent::blockSchema()`. Ajouter un champ là-bas suffit à le rendre
 * éditable ici.
 *
 * Forme stockée : texte/textarea/html = `{"fr": "...", "en": "..."}`, liste =
 * `{"fr": [...], "en": [...]}` (éditée ligne par ligne, colonnes Français | English),
 * image = `{"src": "storage/site-content/x.jpg" | "img/x.jpg", "alt": "..."}`, link/url/select
 * = une valeur simple. La conversion vers/depuis ce que les champs Filament attendent est
 * faite par `EditSiteContent`.
 */
class SiteContentResource extends Resource
{
    protected static ?string $model = SiteContent::class;

    protected static ?string $slug = 'contenu';

    protected static ?string $modelLabel = 'bloc';

    protected static ?string $pluralModelLabel = 'blocs';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $breadcrumb = 'Contenu du site';

    protected static ?string $navigationLabel = 'Pages & blocs';

    /** Groupe de menu du contenu du site (déclaré par AdminPanelProvider). */
    public const NAV_GROUP = 'Contenu du site';

    protected static string|UnitEnum|null $navigationGroup = self::NAV_GROUP;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static ?int $navigationSort = 1;

    /** URL lisible : /admin/contenu/hero plutôt qu'un identifiant numérique. */
    protected static ?string $recordRouteKeyName = 'key';

    /** Onglets de la liste => pages du site qu'ils regroupent. */
    public const TABS = [
        'home' => ['label' => 'Accueil', 'icon' => 'heroicon-m-home', 'pages' => ['home']],
        'pages' => ['label' => 'Pages du site', 'icon' => 'heroicon-m-document-duplicate', 'pages' => [
            'formations', 'marche', 'produits', 'producteurs', 'besoins', 'boutique', 'communaute',
            'evenements', 'placali', 'fondateur', 'contact', 'legal',
        ]],
        'general' => ['label' => 'Réglages généraux', 'icon' => 'heroicon-m-cog-6-tooth', 'pages' => ['general']],
    ];

    /** Longueurs maximales par type (mêmes valeurs que l'ancien écran). */
    private const MAX = ['text' => 400, 'textarea' => 6000, 'html' => 600];

    /** @return array<string, array{label: string, hint?: string, fields: list<array>, repeater?: array}> */
    public static function sections(): array
    {
        static $schema;

        return $schema ??= require app_path('Livewire/Admin/content-sections.php');
    }

    /** Schéma d'édition d'une ligne (section du site ou bloc libre). */
    public static function sectionFor(?SiteContent $record): ?array
    {
        return $record ? SiteContent::schemaFor($record->key, $record->kind) : null;
    }

    /** Nom du bloc dans la liste : libellé court de la section, ou titre du bloc libre. */
    public static function titleFor(SiteContent $record): string
    {
        if ($record->isBlock()) {
            $title = trim(strip_tags((string) data_get($record->data, 'title.fr')));

            return $title !== '' ? $title : 'Bloc sans titre';
        }

        $section = self::sectionFor($record) ?? [];

        return $section['nav']['label'] ?? $section['label'] ?? $record->label;
    }

    private static function descriptionFor(SiteContent $record): ?string
    {
        if ($record->isBlock()) {
            $where = $record->page === 'home'
                ? 'Bloc ajouté'
                : 'Bloc ajouté · '.Str::lcfirst(SiteContent::PLACEMENTS[$record->placement ?: 'bottom']);

            return $record->is_visible ? $where : $where.' · masqué du site';
        }

        $hint = self::sectionFor($record)['hint'] ?? null;
        $hint = $hint ? Str::ucfirst(Str::limit($hint, 150)) : null;

        return $record->is_visible ? $hint : trim('Masqué du site. '.$hint);
    }

    /**
     * Page publique où voir le bloc (bouton « Voir sur le site ») : pour une section, `preview`
     * du schéma (nom de route avec `#ancre` facultative, l'accueil par défaut ; `null` = aucune
     * page, ex. pages d'erreur — le bouton est alors masqué) ; pour un bloc libre, sa page.
     */
    public static function previewUrlFor(SiteContent $record): ?string
    {
        if ($record->isBlock()) {
            $route = SiteContent::BLOCK_PAGES[$record->page] ?? 'home';

            return (Route::has($route) ? route($route) : route('home')).'#'.$record->key;
        }

        $nav = self::sectionFor($record)['nav'] ?? [];
        if (array_key_exists('preview', $nav) && $nav['preview'] === null) {
            return null;
        }

        $preview = $nav['preview'] ?? 'home';
        [$routeName, $anchor] = array_pad(explode('#', $preview, 2), 2, null);

        $url = Route::has($routeName) ? route($routeName) : route('home');

        return $anchor ? $url.'#'.$anchor : $url;
    }

    public static function canCreate(): bool
    {
        return false; // les blocs libres se créent par « Ajouter un bloc » (ListSiteContents)
    }

    /** Seul un bloc libre se supprime : une section du site se masque. */
    public static function canDelete($record): bool
    {
        return $record instanceof SiteContent && $record->isBlock();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where(fn (Builder $query) => $query
            ->whereIn('key', array_keys(self::sections()))
            ->orWhere('kind', SiteContent::KIND_BLOCK));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components(function (?SiteContent $record): array {
            $section = self::sectionFor($record);
            if (! $section) {
                return [];
            }

            $components = [];

            if ($record->isBlock()) {
                $components[] = Section::make('Réglages du bloc')
                    ->columns(['default' => 1, 'md' => 3])
                    ->schema([
                        Select::make('page')->label('Page')
                            ->options(self::blockPageOptions())
                            ->in(array_keys(SiteContent::BLOCK_PAGES))
                            ->selectablePlaceholder(false)->required()->live(),
                        Select::make('placement')->label('Emplacement')
                            ->options(SiteContent::PLACEMENTS)
                            ->in(array_keys(SiteContent::PLACEMENTS))
                            ->selectablePlaceholder(false)
                            ->visible(fn (Get $get): bool => $get('page') !== 'home')
                            ->helperText('Sur l\'accueil, l\'ordre se règle dans la liste.'),
                        Toggle::make('is_visible')->label('Affiché sur le site')->inline(false),
                    ]);
            } elseif ($record->isHideable()) {
                $components[] = Section::make('Affichage')->schema([
                    Toggle::make('is_visible')->label('Affiché sur le site')
                        ->helperText('Décochez pour retirer ce bloc du site sans perdre son contenu.'),
                ]);
            }

            $fields = array_map(fn (array $field) => self::field('data.', $field), $section['fields']);

            if (isset($section['repeater'])) {
                $fields[] = self::repeater($section['repeater']);
            }

            $components[] = Section::make($record->isBlock() ? 'Contenu du bloc' : $section['label'])
                ->description('La colonne « English » est facultative : vide, le texte français est repris sur la version anglaise du site.')
                ->schema($fields);

            return $components;
        });
    }

    /** Pages qui peuvent recevoir un bloc libre, avec leur libellé. */
    public static function blockPageOptions(): array
    {
        return array_intersect_key(SiteContent::PAGES, SiteContent::BLOCK_PAGES);
    }

    /** Liste d'éléments d'une section (cartes, chiffres, étapes, vues…). */
    private static function repeater(array $rep): Repeater
    {
        $fixed = $rep['fixed'] ?? false;

        return Repeater::make('data.'.$rep['path'])
            ->label(str($rep['label'])->plural()->toString())
            ->schema([
                ...array_map(fn (array $field) => self::field('', $field), $rep['fields']),
                Toggle::make('visible')->label('Affiché sur le site')->default(true),
            ])
            ->itemLabel(function (array $state) use ($rep): string {
                $text = fn (string $f): string => trim(strip_tags((string) data_get($state, "$f.fr")));
                $name = collect([
                    // Un chiffre : « 5 000+ · Membres actifs ».
                    implode(' · ', array_filter([$text('value'), $text('label')])),
                    $text('title'),
                ])->first(fn (string $value) => $value !== '') ?: $rep['label'];

                return ($state['visible'] ?? true) === false ? $name.' — masqué' : $name;
            })
            ->addActionLabel($rep['add'] ?? 'Ajouter')
            ->maxItems($rep['max'] ?? null)
            ->defaultItems(0)
            ->addable(! $fixed)
            ->deletable(! $fixed)
            ->reorderable(! $fixed)
            ->reorderableWithButtons(! $fixed)
            ->collapsible()
            ->collapsed()
            ->columns(1);
    }

    /**
     * Un champ du schéma CMS → composant Filament. `$prefix` = `data.` pour un champ de la
     * section, vide pour un champ d'élément de répéteur.
     */
    private static function field(string $prefix, array $field): Component
    {
        [$name, $type] = $field;
        $label = preg_replace('/\s*\((?:une entrée|une|un) par ligne\)/u', '', $field[2] ?? $name);
        $options = $field[3] ?? [];
        $path = $prefix.$name;

        if ($type === 'image') {
            return Fieldset::make($label)->columns(['default' => 1, 'md' => 2])->schema([
                FileUpload::make($path.'.src')->hiddenLabel()
                    ->image()->acceptedFileTypes(Uploads::IMAGE_TYPES)->imageEditor()->disk('public')->directory('site-content')
                    ->maxSize(4096)->imagePreviewHeight('140'),
                TextInput::make($path.'.alt')->label('Texte alternatif')->maxLength(200)
                    ->helperText('Décrit l\'image (référencement + accessibilité).'),
            ]);
        }

        if ($type === 'link') {
            $choices = SiteContent::LINK_TARGETS + (($options['other'] ?? false) ? [SiteContent::LINK_OTHER => 'Autre adresse…'] : []);

            return Select::make($path)->label($label)
                ->options($choices)->in(array_keys($choices))
                ->placeholder('— Choisir une page —')
                ->live();
        }

        if ($type === 'url') {
            return TextInput::make($path)->label($label)
                ->maxLength(500)
                ->placeholder('/formations ou https://…')
                ->regex('#^(https?://[^\s<>"]+|/(?!/)[^\s<>"]*)$#i')
                ->validationMessages(['regex' => 'Commencez par « / » (une page du site) ou par « https:// ».'])
                ->helperText('Une page du site (« /formations ») ou une adresse complète (« https://… »).')
                ->visible(fn (Get $get): bool => ! isset($options['when']) || $get($prefix.$options['when']) === SiteContent::LINK_OTHER);
        }

        if ($type === 'select') {
            return Select::make($path)->label($label)
                ->options($options['options'] ?? [])->in(array_keys($options['options'] ?? []))
                ->default($options['default'] ?? null)
                ->selectablePlaceholder(false);
        }

        if ($type === 'list') {
            return Repeater::make($path)->label($label)
                ->table([
                    TableColumn::make('Français'),
                    TableColumn::make('English'),
                ])
                ->schema([
                    TextInput::make('fr')->maxLength(400),
                    TextInput::make('en')->maxLength(400)->placeholder('Vide = français repris'),
                ])
                ->addActionLabel('Ajouter une ligne')
                ->defaultItems(0)
                ->reorderable()
                ->compact();
        }

        $max = $options['max'] ?? self::MAX[$type] ?? self::MAX['text'];
        $isRich = $type === 'html' && ($options['editor'] ?? null) === 'rich';

        $input = fn (string $locale) => match (true) {
            $isRich => RichEditor::make("$path.$locale")
                ->toolbarButtons([['bold', 'italic', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList'], ['undo', 'redo']])
                ->maxLength($max),
            $type === 'textarea' => Textarea::make("$path.$locale")->rows(3)->maxLength($max),
            $type === 'html' => Textarea::make("$path.$locale")->rows(2)->maxLength($max),
            default => TextInput::make("$path.$locale")->maxLength($max),
        };

        $hint = $type === 'html' && ! $isRich ? 'Balises autorisées : <br>, <em>, <strong>.' : null;

        return Fieldset::make($label)
            ->columns(['default' => 1, 'lg' => $isRich ? 1 : 2])
            ->schema([
                $input('fr')->label('Français')->helperText($hint),
                $input('en')->label('English')->placeholder($isRich ? null : 'Vide = texte français repris'),
            ]);
    }

    /** Tri de la liste : les pages dans l'ordre du menu du site, puis l'ordre des blocs. */
    private static function sortByPage(Builder $query): Builder
    {
        $pages = array_keys(SiteContent::PAGES);
        $case = 'CASE page '.implode(' ', array_fill(0, count($pages), 'WHEN ? THEN ?')).' ELSE ? END';
        $bindings = [];
        foreach ($pages as $i => $page) {
            array_push($bindings, $page, $i);
        }
        $bindings[] = count($pages);

        return $query->orderByRaw($case, $bindings)->orderBy('position')->orderBy('id');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query): Builder => self::sortByPage($query))
            ->reorderable('position', fn ($livewire): bool => ($livewire->activeTab ?? 'home') === 'home')
            // Le glisser-déposer écrit en masse (sans les events du modèle) : on renumérote
            // l'accueil par l'instance — bandeau principal remis en tête, cache du site vidé.
            ->afterReordering(fn () => SiteContent::normalizeHomeOrder())
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()->color('gray')
                ->icon($isReordering ? 'heroicon-m-check' : 'heroicon-m-arrows-up-down')
                ->label($isReordering ? 'Terminer' : 'Changer l\'ordre'))
            ->paginated(false)
            ->recordUrl(fn (SiteContent $record): string => self::getUrl('edit', ['record' => $record]))
            ->recordClasses(fn (SiteContent $record): ?string => $record->is_visible ? null : 'rdm-row-muted')
            ->columns([
                TextColumn::make('label')->label('Bloc')->weight('bold')
                    ->state(fn (SiteContent $record): string => self::titleFor($record))
                    ->description(fn (SiteContent $record): ?string => self::descriptionFor($record))
                    ->icon(fn (SiteContent $record): string => $record->isBlock()
                        ? 'heroicon-o-squares-plus'
                        : (self::sectionFor($record)['nav']['icon'] ?? 'heroicon-o-document-text'))
                    ->wrap(),
                TextColumn::make('page')->label('Page')->badge()->color('gray')
                    ->formatStateUsing(fn (?string $state): string => SiteContent::PAGES[$state] ?? '—')
                    ->visible(fn ($livewire): bool => ($livewire->activeTab ?? null) === 'pages'),
                ToggleColumn::make('is_visible')->label('Affiché')
                    ->disabled(fn (SiteContent $record): bool => ! $record->isHideable())
                    ->tooltip(fn (SiteContent $record): ?string => $record->isHideable()
                        ? null
                        : 'Toujours affiché (bandeau de page, en-tête, pied de page ou réglage du site).')
                    ->afterStateUpdated(fn () => SiteContent::forgetCache()),
                TextColumn::make('updated_at')->label('Modifié')->since(),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier'),
                Action::make('site')->label('Voir')->icon('heroicon-m-arrow-top-right-on-square')->color('gray')
                    ->url(fn (SiteContent $record): ?string => self::previewUrlFor($record), shouldOpenInNewTab: true)
                    ->visible(fn (SiteContent $record): bool => self::previewUrlFor($record) !== null),
                self::deleteBlockAction(DeleteAction::make()),
            ]);
    }

    /** Suppression d'un bloc libre (liste et page d'édition) : ses photos partent avec lui. */
    public static function deleteBlockAction(DeleteAction $action): DeleteAction
    {
        return $action
            ->visible(fn (SiteContent $record): bool => $record->isBlock())
            ->modalHeading('Supprimer ce bloc ?')
            ->modalDescription('Le bloc et sa photo seront supprimés définitivement. Pour seulement le retirer du site, décochez plutôt « Affiché ».')
            ->after(function (SiteContent $record): void {
                foreach (self::uploadedImages($record->data ?? [], self::sectionFor($record) ?? ['fields' => []]) as $src) {
                    Storage::disk('public')->delete(Str::after($src, 'storage/'));
                }
                if ($record->page === 'home') {
                    SiteContent::normalizeHomeOrder();
                }
            });
    }

    /**
     * Applique $fn à chaque `src` d'image d'une donnée de bloc (champs directs et éléments du
     * répéteur). $fn reçoit la valeur et un chemin lisible (`image`, `cards.0.image`).
     */
    public static function mapImages(array $data, array $section, callable $fn): array
    {
        foreach ($section['fields'] ?? [] as $field) {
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

    /** @return list<string> les `src` qui sont des fichiers téléversés (`storage/...`) */
    public static function uploadedImages(array $data, array $section): array
    {
        $found = [];
        self::mapImages($data, $section, function (?string $src) use (&$found): ?string {
            if (is_string($src) && str_starts_with($src, 'storage/')) {
                $found[] = $src;
            }

            return $src;
        });

        return $found;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSiteContents::route('/'),
            'edit' => EditSiteContent::route('/{record}'),
        ];
    }
}
