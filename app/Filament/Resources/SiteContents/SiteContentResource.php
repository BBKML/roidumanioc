<?php

namespace App\Filament\Resources\SiteContents;

use App\Filament\Resources\SiteContents\Pages\EditSiteContent;
use App\Filament\Resources\SiteContents\Pages\ListSiteContents;
use App\Models\SiteContent;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;
use UnitEnum;

use function Filament\Support\original_request;

/**
 * « Contenu du site » : une ligne `site_contents` par section de la vitrine. Le formulaire
 * de chaque section est construit à partir du schéma partagé
 * `app/Livewire/Admin/content-sections.php` (le même que lit `SiteContent` pour résoudre les
 * langues) — ajouter un champ là-bas suffit à le rendre éditable ici.
 *
 * Forme stockée (inchangée) : texte/textarea/html = `{"fr": "...", "en": "..."}`, liste =
 * `{"fr": [...], "en": [...]}`, image = `{"src": "storage/site-content/x.jpg" | "img/x.jpg",
 * "alt": "..."}`. La conversion vers/depuis ce que les champs Filament attendent est faite par
 * `EditSiteContent` (images) et par les champs eux-mêmes (listes).
 *
 * Menu : chaque section a SA propre entrée (« Bandeau principal », « Pied de page »,
 * « Référencement (SEO) »…), rangée dans « Contenu du site · Accueil » (dans l'ordre de la
 * page d'accueil) ou « Contenu du site · Général » — libellé, icône et groupe viennent de la
 * clé `nav` du schéma. Le stockage, lui, ne change pas : une ligne `site_contents` par
 * section, ce qui garde l'invalidation du cache du site public en un seul endroit.
 */
class SiteContentResource extends Resource
{
    protected static ?string $model = SiteContent::class;

    protected static ?string $slug = 'contenu';

    protected static ?string $modelLabel = 'section';

    protected static ?string $pluralModelLabel = 'contenu du site';

    protected static ?string $navigationLabel = 'Textes & images du site';

    protected static string|UnitEnum|null $navigationGroup = self::NAV_GROUPS['general'];

    /** Groupes de menu des sections (déclarés dans cet ordre par AdminPanelProvider). */
    public const NAV_GROUPS = [
        'accueil' => 'Contenu du site · Accueil',
        // Pages dédiées (Marché, Placali, fondateur, événements, textes légaux…).
        'pages' => 'Contenu du site · Pages',
        'general' => 'Contenu du site · Général',
    ];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static ?int $navigationSort = 1;

    /** URL lisible : /admin/contenu/hero plutôt qu'un identifiant numérique. */
    protected static ?string $recordRouteKeyName = 'key';

    /** Longueurs maximales par type (mêmes valeurs que l'ancien écran). */
    private const MAX = ['text' => 400, 'textarea' => 6000, 'html' => 600];

    /** @return array<string, array{label: string, hint?: string, fields: list<array>, repeater?: array}> */
    public static function sections(): array
    {
        static $schema;

        return $schema ??= require app_path('Livewire/Admin/content-sections.php');
    }

    public static function sectionFor(?SiteContent $record): ?array
    {
        return $record ? (self::sections()[$record->key] ?? null) : null;
    }

    /**
     * Une entrée de menu par section existante (au lieu d'une seule entrée « Textes &
     * images » vers la liste). Une section du schéma pas encore présente en base n'a pas
     * d'entrée : son lien mènerait à une 404.
     *
     * @return list<NavigationItem>
     */
    public static function getNavigationItems(): array
    {
        $existing = SiteContent::query()->pluck('key')->all();
        $editRoute = static::getRouteBaseName().'.edit';
        $items = [];
        $sort = 0;

        foreach (self::sections() as $key => $section) {
            $sort++;

            if (! in_array($key, $existing, true)) {
                continue;
            }

            $nav = $section['nav'] ?? [];

            $items[] = NavigationItem::make($nav['label'] ?? $section['label'])
                ->key('site-content.'.$key)
                ->group(self::NAV_GROUPS[$nav['group'] ?? 'general'] ?? self::NAV_GROUPS['general'])
                ->icon($nav['icon'] ?? 'heroicon-o-document-text')
                ->sort($sort)
                ->url(static::getUrl('edit', ['record' => $key]))
                ->activeWhen(function () use ($editRoute, $key): bool {
                    $request = original_request();
                    $record = $request->route('record');

                    return $request->routeIs($editRoute)
                        && ($record instanceof SiteContent ? $record->key : $record) === $key;
                });
        }

        return $items;
    }

    /**
     * Page publique où voir la section (bouton « Voir sur le site ») : `preview` du schéma,
     * nom de route avec `#ancre` facultative ; l'accueil par défaut. `preview => null` =
     * aucune page à ouvrir (pages d'erreur) : le bouton est alors masqué.
     */
    public static function previewUrlFor(SiteContent $record): ?string
    {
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
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('key', array_keys(self::sections()));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components(function (?SiteContent $record): array {
            $section = self::sectionFor($record);
            if (! $section) {
                return [];
            }

            $components = array_map(
                fn (array $field) => self::field('data.'.$field[0], $field[1], $field[2] ?? $field[0], $field[3] ?? []),
                $section['fields'],
            );

            if (isset($section['repeater'])) {
                $rep = $section['repeater'];
                $components[] = Repeater::make('data.'.$rep['path'])
                    ->label(str($rep['label'])->plural()->toString())
                    ->schema(array_map(
                        fn (array $field) => self::field($field[0], $field[1], $field[2] ?? $field[0], $field[3] ?? []),
                        $rep['fields'],
                    ))
                    ->itemLabel(fn (array $state): ?string => data_get($state, 'title.fr') ?: data_get($state, 'label.fr') ?: $rep['label'])
                    ->addable(! ($rep['fixed'] ?? false))
                    ->deletable(! ($rep['fixed'] ?? false))
                    ->reorderable(! ($rep['fixed'] ?? false))
                    ->collapsible()
                    ->columns(1);
            }

            return [
                Section::make($section['label'])
                    ->description(($section['hint'] ?? '').' — la colonne « English » est facultative : vide, le texte français est repris sur la version anglaise du site.')
                    ->schema($components),
            ];
        });
    }

    /**
     * Un champ du schéma CMS → composant Filament. `$path` est relatif à la section
     * (`data.title`) ou à l'élément de répéteur (`title`).
     */
    private static function field(string $path, string $type, string $label, array $options): Component
    {
        if ($type === 'image') {
            return Fieldset::make($label)->columns(['default' => 1, 'md' => 2])->schema([
                FileUpload::make($path.'.src')->hiddenLabel()
                    ->image()->imageEditor()->disk('public')->directory('site-content')
                    ->maxSize(4096)->imagePreviewHeight('140'),
                TextInput::make($path.'.alt')->label('Texte alternatif')->maxLength(200)
                    ->helperText('Décrit l\'image (référencement + accessibilité).'),
            ]);
        }

        $max = $options['max'] ?? self::MAX[$type] ?? self::MAX['text'];

        $input = fn (string $locale) => match (true) {
            $type === 'list' => Textarea::make("$path.$locale")->rows(4)
                ->formatStateUsing(fn ($state): string => is_array($state) ? implode("\n", $state) : (string) $state)
                ->dehydrateStateUsing(fn ($state): array => collect(preg_split('/\r\n|\r|\n/', (string) $state))
                    ->map(fn ($line) => trim($line))->filter()->values()->all()),
            $type === 'html' && ($options['editor'] ?? null) === 'rich' => RichEditor::make("$path.$locale")
                ->toolbarButtons([['bold', 'italic', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList'], ['undo', 'redo']])
                ->maxLength($max),
            $type === 'textarea' => Textarea::make("$path.$locale")->rows(3)->maxLength($max),
            $type === 'html' => Textarea::make("$path.$locale")->rows(2)->maxLength($max),
            default => TextInput::make("$path.$locale")->maxLength($max),
        };

        $hint = match (true) {
            $type === 'list' => 'Une entrée par ligne.',
            $type === 'html' && ($options['editor'] ?? null) !== 'rich' => 'Balises autorisées : <br>, <em>, <strong>.',
            default => null,
        };

        $isRich = $type === 'html' && ($options['editor'] ?? null) === 'rich';

        return Fieldset::make($label)
            ->columns(['default' => 1, 'lg' => $isRich ? 1 : 2])
            ->schema([
                $input('fr')->label('Français')->helperText($hint),
                $input('en')->label('English')->placeholder($isRich ? null : 'Vide = texte français repris'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->paginated(false)
            ->recordUrl(fn (SiteContent $record): string => self::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('section')->label('Section')->weight('bold')
                    ->state(fn (SiteContent $record): string => self::sectionFor($record)['label'] ?? $record->label)
                    ->description(fn (SiteContent $record): ?string => self::sectionFor($record)['hint'] ?? null)
                    ->wrap(),
                TextColumn::make('updated_at')->label('Modifiée')->since()->sortable(),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSiteContents::route('/'),
            'edit' => EditSiteContent::route('/{record}'),
        ];
    }
}
