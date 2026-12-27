<?php

namespace App\Filament\Resources\RegistrationForms\Schemas;

use App\Enums\RegistrationFormStatus;
use App\Support\RegistrationFormItems;
use App\Support\Uploads;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * Éditeur d'un formulaire de campagne. Les blocs « à points » sont des répéteurs (un point =
 * partie en gras facultative + texte, ou un sous-titre) — convertis vers/depuis le texte
 * stocké par les pages Create/Edit (`RegistrationFormItems`).
 */
class RegistrationFormForm
{
    /** Colonnes stockées en texte « à points », avec leur longueur maximale. */
    public const ITEM_FIELDS = [
        'objectives' => 3000,
        'schedule_info' => 3000,
        'program' => 3000,
        'certifications' => 3000,
        'price_note' => 2000,
        'payment_methods' => 2000,
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Tabs::make('Formulaire')
                ->persistTabInQueryString()
                ->tabs([
                    Tab::make('Présentation')->icon('heroicon-m-megaphone')->schema([
                        Grid::make(['default' => 1, 'lg' => 3])->schema([
                            Section::make()->columnSpan(['lg' => 2])->schema([
                                TextInput::make('title')->label('Titre de la formation')->required()->maxLength(160)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state, string $operation): void {
                                        // Le lien est proposé depuis le titre tant qu'on ne l'a pas retouché (création seulement :
                                        // changer le lien d'un formulaire publié casserait les liens déjà partagés).
                                        if ($operation === 'create' && (blank($get('slug')) || $get('slug') === Str::slug((string) $old))) {
                                            $set('slug', Str::slug((string) $state));
                                        }
                                    }),
                                TextInput::make('subtitle')->label('Sous-titre')->maxLength(200),
                                Textarea::make('intro')->label('Introduction')->rows(5)->maxLength(2000),
                            ]),
                            Section::make()->columnSpan(['lg' => 1])->schema([
                                ToggleButtons::make('status')->label('Statut')->options(RegistrationFormStatus::class)
                                    ->default(RegistrationFormStatus::Brouillon->value)->inline()->required()
                                    ->helperText('Brouillon : la page publique répond « introuvable ».'),
                                TextInput::make('slug')->label('Lien public')->required()->maxLength(160)
                                    ->alphaDash()->unique(ignoreRecord: true)
                                    ->prefix('/inscription/')
                                    ->helperText('Évitez de le changer une fois le lien partagé.'),
                                TextInput::make('whatsapp_number')->label('Numéro WhatsApp de contact')->maxLength(40)->tel(),
                                FileUpload::make('cover_image_path')->label('Affiche')
                                    ->image()->acceptedFileTypes(Uploads::IMAGE_TYPES)->imageEditor()->disk('public')->directory('registration-forms')
                                    ->maxSize(4096)->imagePreviewHeight('180'),
                            ]),
                        ]),
                    ]),

                    Tab::make('Programme')->icon('heroicon-m-list-bullet')->schema([
                        self::items('objectives', 'Objectifs', 'Ce que les participants sauront faire.'),
                        self::items('schedule_info', 'Dates, lieu & format'),
                        self::items('program', 'Programme', 'Ajoutez des sous-titres pour découper par jour ou par module.'),
                        self::items('certifications', 'Certification & avantages'),
                    ]),

                    Tab::make('Investissement')->icon('heroicon-m-banknotes')->schema([
                        Section::make('Tarif')->columns(2)->schema([
                            TextInput::make('price_amount')->label('Tarif affiché (paiement intégral)')->maxLength(120)
                                ->placeholder('Ex. 150 000 FCFA'),
                            TextInput::make('deposit_amount')->label('Réservation de place (acompte)')->maxLength(120)
                                ->placeholder('Ex. 50 000 FCFA')->helperText('Facultatif.'),
                            Textarea::make('deposit_note')->label('Conditions de la réservation (solde, bonus…)')
                                ->rows(2)->maxLength(1000)->columnSpanFull(),
                        ]),
                        Section::make('Offre « premiers inscrits »')
                            ->description('Affiche un compte à rebours jusqu\'à l\'échéance, puis un message de fin d\'offre. Heure d\'Abidjan.')
                            ->schema([
                                DateTimePicker::make('early_bird_deadline')->label('Échéance')->seconds(false)->native(false)
                                    ->displayFormat('d/m/Y H:i'),
                            ]),
                        self::items('price_note', 'Détail du tarif'),
                        self::items('payment_methods', 'Moyens de paiement acceptés'),
                    ]),
                ]),
        ]);
    }

    private static function items(string $field, string $label, ?string $description = null): Section
    {
        $max = self::ITEM_FIELDS[$field];

        return Section::make($label)
            ->description($description)
            ->collapsible()
            ->schema([
                Repeater::make($field)->hiddenLabel()
                    ->schema([
                        ToggleButtons::make('type')->hiddenLabel()->inline()->grouped()
                            ->options(['text' => 'Point', 'heading' => 'Sous-titre'])
                            ->default('text')->live(),
                        Grid::make(['default' => 1, 'md' => 3])->schema([
                            TextInput::make('label')->label('Partie en gras')->maxLength(200)
                                ->visible(fn (Get $get): bool => $get('type') !== 'heading'),
                            TextInput::make('text')
                                ->label(fn (Get $get): string => $get('type') === 'heading' ? 'Sous-titre' : 'Texte')
                                ->maxLength(1000)
                                ->columnSpan(fn (Get $get): array => $get('type') === 'heading' ? ['md' => 3] : ['md' => 2]),
                        ]),
                    ])
                    ->addActionLabel('Ajouter un point')
                    ->reorderableWithButtons()
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => Str::limit(trim(($state['label'] ?? '').' '.($state['text'] ?? '')), 70) ?: null)
                    ->defaultItems(0)
                    ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail) use ($max, $label): void {
                        if (mb_strlen(RegistrationFormItems::serialize(is_array($value) ? $value : [])) > $max) {
                            $fail("Le bloc « {$label} » dépasse {$max} caractères.");
                        }
                    }),
            ]);
    }

    /** Texte stocké → points éditables (remplissage du formulaire). */
    public static function toItems(array $data): array
    {
        foreach (array_keys(self::ITEM_FIELDS) as $field) {
            $data[$field] = RegistrationFormItems::parse($data[$field] ?? null);
        }

        return $data;
    }

    /** Points édités → texte stocké (enregistrement). Vide = null. */
    public static function toText(array $data): array
    {
        foreach (array_keys(self::ITEM_FIELDS) as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = RegistrationFormItems::serialize(is_array($data[$field]) ? $data[$field] : []) ?: null;
            }
        }

        return $data;
    }
}
