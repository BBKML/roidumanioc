<?php

namespace App\Filament\Resources\Formations\Schemas;

use App\Enums\LessonType;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Formulaire d'une leçon (modale du constructeur de programme). Mêmes règles qu'avant
 * (sources vidéo, limites de taille, disques privés) + contenu riche, quiz et diffusion.
 */
class LessonForm
{
    /** @return array<int, mixed> */
    public static function components(): array
    {
        $videoMaxKb = (int) config('media.video_max_mb') * 1024;
        $fileMaxKb = (int) config('media.attachment_max_mb') * 1024;

        return [
            Grid::make(['default' => 1, 'md' => 3])->schema([
                TextInput::make('title')->label('Titre de la leçon')->required()->maxLength(160)->columnSpan(['md' => 2]),
                TextInput::make('duration_label')->label('Durée')->maxLength(40)->placeholder('Ex. 12 min'),
            ]),

            ToggleButtons::make('type')->label('Type de leçon')
                ->options(LessonType::class)
                ->icons([
                    LessonType::Video->value => 'heroicon-m-play-circle',
                    LessonType::Document->value => 'heroicon-m-document-text',
                    LessonType::Quiz->value => 'heroicon-m-question-mark-circle',
                ])
                ->default(LessonType::Video->value)
                ->inline()->required()->live(),

            Section::make('Vidéo')
                ->compact()
                ->visible(fn (Get $get): bool => self::typeIs($get, LessonType::Video))
                ->schema([
                    Select::make('video_provider')->label('Source')
                        ->options([
                            'none' => 'Aucune vidéo',
                            'link' => 'Lien YouTube / Vimeo',
                            'bunny' => 'Bunny Stream (recommandé pour les formations payantes)',
                            'upload' => 'Fichier téléversé',
                        ])
                        ->default('none')->required()->native(false)->live(),
                    TextInput::make('video_url')->label(fn (Get $get): string => $get('video_provider') === 'bunny' ? 'Identifiant (GUID) ou lien Bunny' : 'Lien de la vidéo')
                        ->maxLength(500)
                        ->visible(fn (Get $get): bool => in_array($get('video_provider'), ['link', 'bunny'], true))
                        ->required(fn (Get $get): bool => in_array($get('video_provider'), ['link', 'bunny'], true)),
                    FileUpload::make('video_path')->label('Fichier vidéo')
                        ->disk(fn (): string => config('media.video_disk'))
                        ->directory(fn (): string => 'lesson-videos/'.now()->format('Y/m'))
                        ->visibility('private')
                        ->acceptedFileTypes(config('media.video_mimetypes'))
                        ->maxSize($videoMaxKb)
                        ->previewable(false)
                        ->helperText('MP4/WebM, '.config('media.video_max_mb').' Mo max. Pour de longues vidéos, préférez Bunny Stream.')
                        ->visible(fn (Get $get): bool => $get('video_provider') === 'upload')
                        ->required(fn (Get $get): bool => $get('video_provider') === 'upload'),
                ]),

            RichEditor::make('content')->label(fn (Get $get): string => self::typeIs($get, LessonType::Quiz) ? 'Consignes (facultatif)' : 'Contenu de la leçon')
                ->toolbarButtons([
                    ['bold', 'italic', 'underline', 'strike', 'link'],
                    ['h2', 'h3'],
                    ['bulletList', 'orderedList', 'blockquote'],
                    ['undo', 'redo'],
                ])
                ->maxLength(50000),

            Section::make('Quiz')
                ->compact()
                ->visible(fn (Get $get): bool => self::typeIs($get, LessonType::Quiz))
                ->schema([
                    TextInput::make('quiz_pass_percent')->label('Score pour réussir')->numeric()->minValue(0)->maxValue(100)
                        ->default(70)->suffix('%')->required()
                        ->helperText('Un quiz réussi marque automatiquement la leçon comme terminée.'),
                    Repeater::make('quiz_questions')->label('Questions')
                        ->schema([
                            TextInput::make('question')->label('Question')->required()->maxLength(300),
                            Repeater::make('options')->label('Réponses possibles')
                                ->schema([
                                    Grid::make(['default' => 4])->schema([
                                        TextInput::make('text')->hiddenLabel()->placeholder('Réponse')->required()->maxLength(200)->columnSpan(3),
                                        Toggle::make('is_correct')->label('Bonne réponse')->inline(false),
                                    ]),
                                ])
                                ->minItems(2)->maxItems(6)->defaultItems(2)
                                ->addActionLabel('Ajouter une réponse')
                                ->reorderable(false)
                                ->rule(fn () => function (string $attribute, $value, \Closure $fail): void {
                                    if (! collect($value)->contains(fn ($option) => (bool) ($option['is_correct'] ?? false))) {
                                        $fail('Cochez au moins une bonne réponse.');
                                    }
                                }),
                            Textarea::make('explanation')->label('Explication (affichée après la réponse)')->rows(2)->maxLength(600),
                        ])
                        ->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                        ->collapsible()
                        ->addActionLabel('Ajouter une question')
                        ->minItems(1)->maxItems(30)
                        ->required(fn (Get $get): bool => self::typeIs($get, LessonType::Quiz)),
                ]),

            Section::make('Ressources à télécharger')
                ->description('PDF, fiches techniques, images — servies uniquement aux inscrits.')
                ->compact()
                ->collapsible()
                ->schema([
                    Repeater::make('attachments')->hiddenLabel()
                        ->relationship()
                        ->orderColumn('position')
                        ->schema([
                            Grid::make(['default' => 1, 'md' => 2])->schema([
                                FileUpload::make('path')->label('Fichier')->required()
                                    ->disk(fn (): string => config('media.attachment_disk'))
                                    ->directory(fn (): string => 'lesson-files/'.now()->format('Y/m'))
                                    ->visibility('private')
                                    ->acceptedFileTypes(config('media.attachment_mimetypes'))
                                    ->maxSize($fileMaxKb)
                                    ->previewable(false)
                                    ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                        $file = is_array($state) ? reset($state) : $state;
                                        if ($file instanceof TemporaryUploadedFile && blank($get('title'))) {
                                            $set('title', Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 155, ''));
                                        }
                                    }),
                                TextInput::make('title')->label('Titre affiché')->required()->maxLength(160),
                            ]),
                        ])
                        ->mutateRelationshipDataBeforeCreateUsing(fn (array $data): array => self::withFileMeta($data))
                        ->mutateRelationshipDataBeforeSaveUsing(fn (array $data): array => self::withFileMeta($data))
                        ->addActionLabel('Joindre un fichier')
                        ->defaultItems(0)
                        ->maxItems(10),
                ]),

            Section::make('Diffusion & interactions')
                ->compact()
                ->columns(['default' => 1, 'md' => 3])
                ->schema([
                    TextInput::make('drip_days')->label('Ouverture programmée')->numeric()->minValue(0)->maxValue(365)
                        ->suffix('jours')->placeholder('Immédiate')
                        ->helperText('Nombre de jours après l\'inscription avant que la leçon s\'ouvre.'),
                    Toggle::make('comments_enabled')->label('Commentaires des apprenants')->inline(false),
                    Toggle::make('is_active')->label('Leçon active')->default(true)->inline(false)
                        ->helperText('Inactive = masquée aux apprenants.'),
                ]),
        ];
    }

    private static function typeIs(Get $get, LessonType $type): bool
    {
        $value = $get('type');

        return ($value instanceof LessonType ? $value->value : $value) === $type->value;
    }

    /** Disque, type MIME et taille réels du fichier stocké — jamais reçus du navigateur. */
    private static function withFileMeta(array $data): array
    {
        $disk = config('media.attachment_disk');
        $storage = Storage::disk($disk);
        $path = $data['path'] ?? null;

        $data['disk'] = $disk;
        if ($path && $storage->exists($path)) {
            $data['mime'] = $storage->mimeType($path) ?: null;
            $data['size'] = (int) $storage->size($path);
        }

        return $data;
    }
}
