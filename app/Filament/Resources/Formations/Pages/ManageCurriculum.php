<?php

namespace App\Filament\Resources\Formations\Pages;

use App\Enums\LessonType;
use App\Filament\Espace\Pages\CoursePlayer;
use App\Filament\Resources\Formations\FormationResource;
use App\Filament\Resources\Formations\Schemas\LessonForm;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Constructeur de programme, façon systeme.io : modules et leçons, ajout/édition en modale,
 * glisser-déposer (modules entre eux, leçons dans un module ou d'un module à l'autre),
 * activer/désactiver, dupliquer, déplacer, supprimer.
 *
 * Toutes les actions re-vérifient que le module/la leçon visé(e) appartient bien à CETTE
 * formation (les identifiants arrivent du navigateur).
 */
class ManageCurriculum extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FormationResource::class;

    protected string $view = 'filament.formations.curriculum';

    protected static ?string $navigationLabel = 'Programme';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-queue-list';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getTitle(): string
    {
        return 'Programme';
    }

    public function getSubheading(): string
    {
        return $this->formation()->title;
    }

    public function getBreadcrumb(): string
    {
        return 'Programme';
    }

    private function formation(): Formation
    {
        /** @var Formation */
        return $this->getRecord();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $modules = $this->formation()->modules()
            ->with(['lessons' => fn ($query) => $query->withCount(['attachments', 'comments'])])
            ->get();

        $lessons = $modules->flatMap->lessons;

        return [
            'formation' => $this->formation(),
            'modules' => $modules,
            'stats' => [
                'modules' => $modules->count(),
                'lessons' => $lessons->count(),
                'active' => $lessons->where('is_active', true)->count(),
                'drip' => $lessons->filter(fn (Lesson $l) => $l->drip_days)->count(),
            ],
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Résolution sûre des identifiants reçus */
    /* ------------------------------------------------------------------ */

    private function module(array $arguments): FormationModule
    {
        return $this->formation()->modules()->findOrFail($arguments['module'] ?? 0);
    }

    private function lesson(array $arguments): Lesson
    {
        return Lesson::where('formation_id', $this->formation()->id)->findOrFail($arguments['lesson'] ?? 0);
    }

    /* ------------------------------------------------------------------ */
    /*  En-tête */
    /* ------------------------------------------------------------------ */

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')->label('Aperçu apprenant')->icon('heroicon-m-play-circle')->color('gray')
                ->url(fn (): string => CoursePlayer::getUrl(['formation' => $this->formation()]), shouldOpenInNewTab: true),
            Action::make('salesPage')->label('Page de vente')->icon('heroicon-m-arrow-top-right-on-square')->color('gray')
                ->url(fn (): string => route('formations.show', $this->formation()), shouldOpenInNewTab: true),
            $this->addModuleAction(),
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Modules */
    /* ------------------------------------------------------------------ */

    private function moduleFormSchema(): array
    {
        return [
            TextInput::make('title')->label('Titre du module')->required()->maxLength(160),
            Textarea::make('description')->label('Description (facultatif)')->rows(3)->maxLength(1000),
        ];
    }

    public function addModuleAction(): Action
    {
        return Action::make('addModule')
            ->label('Ajouter un module')
            ->icon('heroicon-m-plus')
            ->modalHeading('Nouveau module')
            ->modalWidth(Width::Large)
            ->schema($this->moduleFormSchema())
            ->action(function (array $data): void {
                $this->formation()->modules()->create([
                    ...$data,
                    'position' => (int) $this->formation()->modules()->max('position') + 1,
                ]);
                Notification::make()->success()->title('Module ajouté')->send();
            });
    }

    public function editModuleAction(): Action
    {
        return Action::make('editModule')
            ->modalHeading('Modifier le module')
            ->modalWidth(Width::Large)
            ->fillForm(fn (array $arguments): array => $this->module($arguments)->only(['title', 'description']))
            ->schema($this->moduleFormSchema())
            ->action(function (array $data, array $arguments): void {
                $this->module($arguments)->update($data);
                Notification::make()->success()->title('Module enregistré')->send();
            });
    }

    public function toggleModuleAction(): Action
    {
        return Action::make('toggleModule')
            ->action(function (array $arguments): void {
                $module = $this->module($arguments);
                $module->update(['is_active' => ! $module->is_active]);
                Notification::make()->success()
                    ->title($module->is_active ? 'Module activé' : 'Module désactivé — masqué aux apprenants')->send();
            });
    }

    public function moveModuleAction(): Action
    {
        return Action::make('moveModule')
            ->action(function (array $arguments): void {
                $ids = $this->formation()->modules()->pluck('id')->values();
                $index = $ids->search($this->module($arguments)->id);
                $target = ($arguments['direction'] ?? 'down') === 'up' ? $index - 1 : $index + 1;

                if ($index === false || $target < 0 || $target >= $ids->count()) {
                    return;
                }

                $order = $ids->all();
                [$order[$index], $order[$target]] = [$order[$target], $order[$index]];
                $this->saveModuleOrder($order);
            });
    }

    public function deleteModuleAction(): Action
    {
        return Action::make('deleteModule')
            ->requiresConfirmation()
            ->color('danger')
            ->modalHeading('Supprimer ce module ?')
            ->modalDescription(fn (array $arguments): string => ($count = $this->module($arguments)->lessons()->count())
                ? "Ses {$count} leçon(s), leurs vidéos et leurs ressources seront définitivement supprimées."
                : 'Ce module est vide.')
            ->modalSubmitActionLabel('Supprimer')
            ->action(function (array $arguments): void {
                $this->module($arguments)->delete();
                Notification::make()->success()->title('Module supprimé')->send();
            });
    }

    /* ------------------------------------------------------------------ */
    /*  Leçons */
    /* ------------------------------------------------------------------ */

    public function createLessonAction(): CreateAction
    {
        return CreateAction::make('createLesson')
            ->label('Ajouter une leçon')
            ->model(Lesson::class)
            ->modalHeading('Nouvelle leçon')
            ->modalWidth(Width::FourExtraLarge)
            ->schema(LessonForm::components())
            ->createAnother(false)
            ->mutateDataUsing(function (array $data, array $arguments): array {
                $module = $this->module($arguments);

                return [
                    ...$data,
                    'formation_id' => $this->formation()->id,
                    'formation_module_id' => $module->id,
                    'position' => (int) $module->lessons()->max('position') + 1,
                ];
            })
            ->successNotificationTitle('Leçon ajoutée');
    }

    public function editLessonAction(): EditAction
    {
        return EditAction::make('editLesson')
            ->record(fn (array $arguments): Lesson => $this->lesson($arguments))
            ->modalHeading(fn (Lesson $record): string => 'Modifier « '.Str::limit($record->title, 60).' »')
            ->modalWidth(Width::FourExtraLarge)
            ->schema(LessonForm::components())
            ->successNotificationTitle('Leçon enregistrée');
    }

    public function toggleLessonAction(): Action
    {
        return Action::make('toggleLesson')
            ->action(function (array $arguments): void {
                $lesson = $this->lesson($arguments);
                $lesson->update(['is_active' => ! $lesson->is_active]);
                Notification::make()->success()
                    ->title($lesson->is_active ? 'Leçon activée' : 'Leçon désactivée — masquée aux apprenants')->send();
            });
    }

    public function moveLessonAction(): Action
    {
        return Action::make('moveLesson')
            ->modalHeading('Déplacer la leçon')
            ->modalWidth(Width::Medium)
            ->fillForm(fn (array $arguments): array => ['module' => $this->lesson($arguments)->formation_module_id])
            ->schema([
                Select::make('module')->label('Vers le module')->required()->native(false)
                    ->options(fn (): array => $this->formation()->modules()->pluck('title', 'id')->all()),
            ])
            ->action(function (array $data, array $arguments): void {
                $lesson = $this->lesson($arguments);
                $target = $this->formation()->modules()->findOrFail($data['module']);

                if ($target->id !== $lesson->formation_module_id) {
                    $lesson->update([
                        'formation_module_id' => $target->id,
                        'position' => (int) $target->lessons()->max('position') + 1,
                    ]);
                }
                Notification::make()->success()->title('Leçon déplacée dans « '.$target->title.' »')->send();
            });
    }

    /**
     * Copie indépendante : la vidéo téléversée et les ressources sont DUPLIQUÉES sur le disque
     * (sinon supprimer la copie effacerait les fichiers de l'original).
     */
    public function duplicateLessonAction(): Action
    {
        return Action::make('duplicateLesson')
            ->action(function (array $arguments): void {
                $original = $this->lesson($arguments)->load('attachments');

                DB::transaction(function () use ($original): void {
                    $copy = $original->replicate(['position']);
                    $copy->title = Str::limit($original->title.' (copie)', 160, '');
                    $copy->is_active = false;
                    $copy->position = $original->position;
                    $copy->video_path = $this->copyFile($original->video_disk, $original->video_path, 'lesson-videos');
                    $copy->save();

                    // Juste après l'original.
                    Lesson::where('formation_module_id', $original->formation_module_id)
                        ->where('id', '!=', $copy->id)->where('position', '>', $original->position)
                        ->increment('position');
                    $copy->update(['position' => $original->position + 1]);

                    foreach ($original->attachments as $attachment) {
                        /** @var LessonAttachment $attachment */
                        $copy->attachments()->create([
                            ...$attachment->only(['title', 'disk', 'mime', 'size', 'position']),
                            'path' => $this->copyFile($attachment->disk, $attachment->path, 'lesson-files'),
                        ]);
                    }
                });

                Notification::make()->success()->title('Leçon dupliquée')->body('La copie est désactivée : activez-la quand elle est prête.')->send();
            });
    }

    public function deleteLessonAction(): Action
    {
        return Action::make('deleteLesson')
            ->requiresConfirmation()
            ->color('danger')
            ->modalHeading(fn (array $arguments): string => 'Supprimer « '.Str::limit($this->lesson($arguments)->title, 60).' » ?')
            ->modalDescription('La vidéo téléversée, les ressources, les commentaires et la progression des apprenants sur cette leçon seront supprimés.')
            ->modalSubmitActionLabel('Supprimer')
            ->action(function (array $arguments): void {
                $this->lesson($arguments)->delete();
                Notification::make()->success()->title('Leçon supprimée')->send();
            });
    }

    private function copyFile(?string $disk, ?string $path, string $directory): ?string
    {
        if (blank($path)) {
            return null;
        }

        $storage = Storage::disk($disk ?: 'local');
        if (! $storage->exists($path)) {
            return null;
        }

        $target = $directory.'/'.now()->format('Y/m').'/'.Str::random(24).'.'.pathinfo($path, PATHINFO_EXTENSION);
        $storage->copy($path, $target);

        return $target;
    }

    /* ------------------------------------------------------------------ */
    /*  Glisser-déposer */
    /* ------------------------------------------------------------------ */

    /** Ordre des modules après un glisser-déposer. */
    public function reorderModules(array $moduleIds): void
    {
        $this->saveModuleOrder($moduleIds);
    }

    /**
     * Ordre des leçons d'un module après un glisser-déposer — la liste peut contenir une leçon
     * venue d'un autre module (elle change alors de module).
     */
    public function reorderLessons(int|string $moduleId, array $lessonIds): void
    {
        $module = $this->formation()->modules()->findOrFail($moduleId);
        $ids = $this->ownLessonIds($lessonIds);

        DB::transaction(function () use ($module, $ids): void {
            foreach ($ids as $index => $id) {
                Lesson::whereKey($id)->update(['formation_module_id' => $module->id, 'position' => $index + 1]);
            }
        });
    }

    private function saveModuleOrder(array $moduleIds): void
    {
        $own = $this->formation()->modules()->pluck('id');
        $ids = collect($moduleIds)->map(fn ($id) => (int) $id)->filter(fn (int $id) => $own->contains($id))->unique()->values();

        DB::transaction(function () use ($ids): void {
            foreach ($ids as $index => $id) {
                FormationModule::whereKey($id)->update(['position' => $index + 1]);
            }
        });
    }

    /** @return Collection<int, int> */
    private function ownLessonIds(array $lessonIds): Collection
    {
        $own = Lesson::where('formation_id', $this->formation()->id)->pluck('id');

        return collect($lessonIds)->map(fn ($id) => (int) $id)->filter(fn (int $id) => $own->contains($id))->unique()->values();
    }

    /** Libellé et icône du type de leçon, pour la vue. */
    public static function typeIcon(Lesson $lesson): string
    {
        return match ($lesson->type) {
            LessonType::Quiz => 'heroicon-m-question-mark-circle',
            LessonType::Document => 'heroicon-m-document-text',
            default => 'heroicon-m-play-circle',
        };
    }
}
