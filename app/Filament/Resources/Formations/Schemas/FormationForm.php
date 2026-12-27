<?php

namespace App\Filament\Resources\Formations\Schemas;

use App\Enums\FormationStatus;
use App\Models\Formation;
use App\Support\Uploads;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class FormationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Tabs::make('Formation')
                ->persistTabInQueryString()
                ->tabs([
                    Tab::make('Informations')
                        ->icon('heroicon-m-information-circle')
                        ->schema([
                            Grid::make(['default' => 1, 'lg' => 3])->schema([
                                Section::make()
                                    ->columnSpan(['lg' => 2])
                                    ->schema([
                                        TextInput::make('title')->label('Titre')->required()->maxLength(160),
                                        TextInput::make('subtitle')->label('Sous-titre')->maxLength(255)
                                            ->helperText('Une phrase d\'accroche affichée sous le titre sur la page de vente.'),
                                        Grid::make(2)->schema([
                                            TextInput::make('category')->label('Catégorie')->required()->maxLength(60)
                                                ->datalist(fn () => Formation::query()->distinct()->orderBy('category')->pluck('category')->filter()->all()),
                                            TextInput::make('duration_label')->label('Durée affichée')->maxLength(40)->placeholder('Ex. 6 semaines'),
                                        ]),
                                        Textarea::make('description')->label('Description')->rows(5)->maxLength(2000),
                                    ]),
                                Section::make()
                                    ->columnSpan(['lg' => 1])
                                    ->schema([
                                        ToggleButtons::make('status')->label('Statut')
                                            ->options([FormationStatus::Brouillon->value => 'Brouillon', FormationStatus::Publiee->value => 'Publiée'])
                                            ->colors([FormationStatus::Brouillon->value => 'gray', FormationStatus::Publiee->value => 'success'])
                                            ->icons([FormationStatus::Brouillon->value => 'heroicon-m-pencil', FormationStatus::Publiee->value => 'heroicon-m-globe-alt'])
                                            ->default(FormationStatus::Brouillon->value)
                                            ->inline()->required()
                                            ->helperText('Publiez une fois le programme prêt : au moins une leçon active est nécessaire.')
                                            ->rules([
                                                fn (?Formation $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                                    $value = $value instanceof FormationStatus ? $value->value : $value;

                                                    // Seul le PASSAGE en « publiée » est bloqué : une formation déjà
                                                    // en ligne reste modifiable (page de vente, image…).
                                                    if ($value === FormationStatus::Publiee->value && ! $record?->isPublished() && ! $record?->hasVisibleLessons()) {
                                                        $fail('Ajoutez au moins une leçon active dans le programme avant de publier la formation.');
                                                    }
                                                },
                                            ]),
                                        TextInput::make('price')->label('Prix')->numeric()->minValue(0)->maxValue(10_000_000)
                                            ->default(0)->required()->suffix('FCFA')
                                            ->helperText('0 = formation gratuite (accès immédiat). Payante = accès après vérification du paiement.'),
                                        FileUpload::make('image_path')->label('Image de couverture')
                                            ->image()->acceptedFileTypes(Uploads::IMAGE_TYPES)->imageEditor()->disk('public')->directory('formations')
                                            ->maxSize(4096)->imagePreviewHeight('160'),
                                    ]),
                            ]),
                        ]),

                    Tab::make('Page de vente')
                        ->icon('heroicon-m-megaphone')
                        ->schema([
                            Section::make('Ce que vous allez apprendre')
                                ->description('Les bénéfices concrets, une ligne chacun — affichés en liste cochée.')
                                ->schema([
                                    Repeater::make('learning_outcomes')->hiddenLabel()
                                        ->simple(TextInput::make('outcome')->label('Objectif')->required()->maxLength(200))
                                        ->addActionLabel('Ajouter un objectif')
                                        ->reorderableWithButtons()
                                        ->defaultItems(0)
                                        ->maxItems(12),
                                ]),
                            Section::make('Le formateur')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('instructor_name')->label('Nom')->maxLength(120),
                                    TextInput::make('instructor_title')->label('Titre / fonction')->maxLength(160),
                                    Textarea::make('instructor_bio')->label('Présentation')->rows(4)->maxLength(1500)->columnSpanFull(),
                                    FileUpload::make('instructor_avatar_path')->label('Photo')
                                        ->image()->acceptedFileTypes(Uploads::IMAGE_TYPES)->avatar()->imageEditor()->disk('public')->directory('formations/formateurs')->maxSize(2048),
                                ]),
                            Section::make('Questions fréquentes')
                                ->schema([
                                    Repeater::make('faq')->hiddenLabel()
                                        ->schema([
                                            TextInput::make('question')->label('Question')->required()->maxLength(200),
                                            Textarea::make('answer')->label('Réponse')->required()->rows(3)->maxLength(1500),
                                        ])
                                        ->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                                        ->collapsible()
                                        ->addActionLabel('Ajouter une question')
                                        ->reorderableWithButtons()
                                        ->defaultItems(0)
                                        ->maxItems(15),
                                ]),
                        ]),

                    Tab::make('Parcours & certificat')
                        ->icon('heroicon-m-adjustments-horizontal')
                        ->schema([
                            Section::make()->schema([
                                Toggle::make('show_module_titles')->label('Afficher les titres des modules')->default(true)
                                    ->helperText('Désactivé : l\'apprenant voit une simple liste de leçons.'),
                                Toggle::make('sequential_access')->label('Accès séquentiel')
                                    ->helperText('L\'apprenant doit terminer chaque leçon avant d\'ouvrir la suivante.'),
                                Toggle::make('certificate_enabled')->label('Délivrer un certificat de réussite')
                                    ->helperText('Généré automatiquement à 100 % de progression, avec un code de vérification en ligne.'),
                                TextInput::make('access_days')->label('Durée d\'accès')
                                    ->numeric()->integer()->minValue(1)->maxValue(3650)->nullable()->suffix('jours')
                                    ->placeholder('À vie')
                                    ->helperText('Vide = accès à vie. Compte à partir de l\'ouverture de l\'accès (paiement confirmé ou accès donné à la main). S\'applique aux nouveaux accès et aux renouvellements ; sans effet sur une formation gratuite.'),
                            ]),
                        ]),
                ]),
        ]);
    }
}
