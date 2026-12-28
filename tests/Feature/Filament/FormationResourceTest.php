<?php

namespace Tests\Feature\Filament;

use App\Enums\EnrollmentStatus;
use App\Enums\LessonType;
use App\Filament\Resources\Formations\FormationResource;
use App\Filament\Resources\Formations\Pages\CreateFormation;
use App\Filament\Resources\Formations\Pages\EditFormation;
use App\Filament\Resources\Formations\Pages\ManageCurriculum;
use App\Filament\Resources\Formations\RelationManagers\EnrollmentsRelationManager;
use App\Models\Enrollment;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\Lesson;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Formations façon systeme.io côté admin : fiche du cours, programme (modules/leçons), accès manuel. */
class FormationResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Formation $formation;

    private FormationModule $moduleA;

    private FormationModule $moduleB;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');

        $this->admin = User::factory()->admin()->create();
        $this->formation = Formation::create(['title' => 'Culture intensive', 'category' => 'Culture', 'price' => 15000, 'status' => 'publiee']);
        $this->moduleA = $this->formation->modules()->create(['title' => 'Les bases', 'position' => 1]);
        $this->moduleB = $this->formation->modules()->create(['title' => 'Aller plus loin', 'position' => 2]);
    }

    private function lesson(FormationModule $module, string $title, int $position, array $extra = []): Lesson
    {
        return Lesson::create([
            'formation_id' => $this->formation->id, 'formation_module_id' => $module->id,
            'title' => $title, 'type' => 'video', 'position' => $position, ...$extra,
        ]);
    }

    private function curriculum()
    {
        return Livewire::actingAs($this->admin)->test(ManageCurriculum::class, ['record' => $this->formation->getRouteKey()]);
    }

    public function test_the_list_create_edit_and_curriculum_pages_open(): void
    {
        $this->lesson($this->moduleA, 'Préparer le sol', 1);

        $this->actingAs($this->admin)->get(FormationResource::getUrl())->assertOk()->assertSee('Culture intensive');
        $this->actingAs($this->admin)->get(FormationResource::getUrl('create'))->assertOk();
        $this->actingAs($this->admin)->get(FormationResource::getUrl('edit', ['record' => $this->formation]))->assertOk()->assertSee('Page de vente');
        $this->actingAs($this->admin)->get(FormationResource::getUrl('curriculum', ['record' => $this->formation]))
            ->assertOk()->assertSee('Les bases')->assertSee('Aller plus loin')->assertSee('Préparer le sol');
    }

    public function test_learners_cannot_open_the_curriculum_builder(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(FormationResource::getUrl('curriculum', ['record' => $this->formation]))
            ->assertForbidden();
    }

    public function test_creating_a_formation_adds_a_first_module_and_opens_the_programme(): void
    {
        Livewire::actingAs($this->admin)->test(CreateFormation::class)
            ->fillForm(['title' => 'Transformation en attiéké', 'category' => 'Transformation', 'price' => 0, 'status' => 'brouillon'])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(FormationResource::getUrl('curriculum', ['record' => Formation::where('title', 'Transformation en attiéké')->first()]));

        $formation = Formation::where('title', 'Transformation en attiéké')->firstOrFail();
        $this->assertSame(1, $formation->modules()->count());
        $this->assertTrue($formation->isFree());
    }

    public function test_the_sales_page_settings_are_saved(): void
    {
        Repeater::fake();

        Livewire::actingAs($this->admin)->test(EditFormation::class, ['record' => $this->formation->getRouteKey()])
            ->fillForm([
                'subtitle' => 'De la bouture à la récolte',
                'learning_outcomes' => [['outcome' => 'Choisir ses boutures'], ['outcome' => 'Planifier la récolte']],
                'faq' => [['question' => 'Faut-il un terrain ?', 'answer' => 'Non, pas pour commencer.']],
                'instructor_name' => 'Kouamé Yao',
                'certificate_enabled' => true,
                'sequential_access' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->formation->refresh();
        $this->assertSame('De la bouture à la récolte', $this->formation->subtitle);
        $this->assertSame(['Choisir ses boutures', 'Planifier la récolte'], $this->formation->learning_outcomes);
        $this->assertSame('Faut-il un terrain ?', $this->formation->faq[0]['question']);
        $this->assertTrue($this->formation->certificate_enabled);
        $this->assertTrue($this->formation->sequential_access);
    }

    public function test_modules_can_be_added_renamed_hidden_and_deleted_with_their_lessons(): void
    {
        $this->curriculum()->callAction('addModule', ['title' => 'Commercialiser'])->assertHasNoFormErrors();
        $module = $this->formation->modules()->where('title', 'Commercialiser')->firstOrFail();
        $this->assertSame(3, $module->position);

        $this->curriculum()->callAction(TestAction::make('editModule')->arguments(['module' => $module->id]), ['title' => 'Vendre sa récolte']);
        $this->assertSame('Vendre sa récolte', $module->fresh()->title);

        $this->curriculum()->callAction(TestAction::make('toggleModule')->arguments(['module' => $module->id]));
        $this->assertFalse($module->fresh()->is_active);

        $this->lesson($module, 'Fixer son prix', 1);
        $this->curriculum()->callAction(TestAction::make('deleteModule')->arguments(['module' => $module->id]));
        $this->assertModelMissing($module);
        $this->assertDatabaseMissing('lessons', ['title' => 'Fixer son prix']);
    }

    /** « @js » n'est pas compilé dans un attribut de composant Blade : le bouton existait, mais son clic ne faisait rien. */
    public function test_the_curriculum_buttons_carry_a_working_click(): void
    {
        $lesson = $this->lesson($this->moduleA, 'Préparer le sol', 1);
        $html = $this->curriculum()->html();

        $this->assertStringNotContainsString('@js(', $html);
        foreach (['editModule', 'toggleModule', 'deleteModule', 'createLesson'] as $action) {
            $this->assertStringContainsString("mountAction('{$action}', JSON.parse('{\\u0022module\\u0022:{$this->moduleA->id}}'))", $html);
        }
        foreach (['editLesson', 'toggleLesson', 'duplicateLesson', 'moveLesson', 'deleteLesson'] as $action) {
            $this->assertStringContainsString("mountAction('{$action}', JSON.parse('{\\u0022lesson\\u0022:{$lesson->id}}'))", $html);
        }
    }

    public function test_a_lesson_is_created_with_a_video_link_drip_and_comments(): void
    {
        $this->curriculum()
            ->callAction(TestAction::make('createLesson')->arguments(['module' => $this->moduleB->id]), [
                'title' => 'Récolter au bon moment',
                'type' => 'video',
                'video_provider' => 'link',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'content' => '<p>Observez les <strong>feuilles</strong>.</p>',
                'drip_days' => 7,
                'comments_enabled' => true,
                'is_active' => true,
            ])
            ->assertHasNoFormErrors();

        $lesson = Lesson::where('title', 'Récolter au bon moment')->firstOrFail();
        $this->assertSame($this->moduleB->id, $lesson->formation_module_id);
        $this->assertSame(7, $lesson->drip_days);
        $this->assertTrue($lesson->comments_enabled);
        $this->assertNotNull($lesson->embedUrl());
    }

    public function test_a_quiz_needs_a_correct_answer_on_every_question(): void
    {
        $this->curriculum()
            ->callAction(TestAction::make('createLesson')->arguments(['module' => $this->moduleA->id]), [
                'title' => 'Quiz du module 1',
                'type' => 'quiz',
                'quiz_pass_percent' => 50,
                'quiz_questions' => [[
                    'question' => 'Quand planter le manioc ?',
                    'options' => [['text' => 'En saison des pluies', 'is_correct' => false], ['text' => 'En saison sèche', 'is_correct' => false]],
                ]],
            ])
            ->assertHasFormErrors();

        $this->assertDatabaseMissing('lessons', ['title' => 'Quiz du module 1']);

        $this->curriculum()
            ->callAction(TestAction::make('createLesson')->arguments(['module' => $this->moduleA->id]), [
                'title' => 'Quiz du module 1',
                'type' => 'quiz',
                'quiz_pass_percent' => 50,
                'quiz_questions' => [[
                    'question' => 'Quand planter le manioc ?',
                    'options' => [['text' => 'En saison des pluies', 'is_correct' => true], ['text' => 'En saison sèche', 'is_correct' => false]],
                ]],
            ])
            ->assertHasNoFormErrors();

        $quiz = Lesson::where('title', 'Quiz du module 1')->firstOrFail();
        $this->assertSame(LessonType::Quiz, $quiz->type);
        $this->assertCount(1, $quiz->quizQuestions());
    }

    public function test_a_lesson_can_be_edited_hidden_duplicated_and_deleted(): void
    {
        $lesson = $this->lesson($this->moduleA, 'Préparer le sol', 1);

        $this->curriculum()->callAction(TestAction::make('editLesson')->arguments(['lesson' => $lesson->id]), ['title' => 'Préparer son sol'])
            ->assertHasNoFormErrors();
        $this->assertSame('Préparer son sol', $lesson->fresh()->title);

        $this->curriculum()->callAction(TestAction::make('toggleLesson')->arguments(['lesson' => $lesson->id]));
        $this->assertFalse($lesson->fresh()->is_active);

        $this->curriculum()->callAction(TestAction::make('duplicateLesson')->arguments(['lesson' => $lesson->id]));
        $copy = Lesson::where('title', 'Préparer son sol (copie)')->firstOrFail();
        $this->assertFalse($copy->is_active);
        $this->assertSame($this->moduleA->id, $copy->formation_module_id);

        $this->curriculum()->callAction(TestAction::make('deleteLesson')->arguments(['lesson' => $lesson->id]));
        $this->assertModelMissing($lesson);
        $this->assertModelExists($copy);
    }

    public function test_duplicating_a_lesson_copies_its_files_instead_of_sharing_them(): void
    {
        Storage::disk('local')->put('lesson-videos/original.mp4', 'video');
        $lesson = $this->lesson($this->moduleA, 'Vidéo', 1, ['video_provider' => 'upload', 'video_path' => 'lesson-videos/original.mp4', 'video_disk' => 'local']);
        Storage::disk('local')->put('lesson-files/fiche.pdf', '%PDF');
        $lesson->attachments()->create(['title' => 'Fiche', 'disk' => 'local', 'path' => 'lesson-files/fiche.pdf', 'mime' => 'application/pdf', 'size' => 4, 'position' => 1]);

        $this->curriculum()->callAction(TestAction::make('duplicateLesson')->arguments(['lesson' => $lesson->id]));
        $copy = Lesson::where('title', 'Vidéo (copie)')->firstOrFail();

        $this->assertNotSame($lesson->video_path, $copy->video_path);
        Storage::disk('local')->assertExists($copy->video_path);

        $copy->delete();
        Storage::disk('local')->assertExists('lesson-videos/original.mp4');
        Storage::disk('local')->assertExists('lesson-files/fiche.pdf');
    }

    public function test_drag_and_drop_reorders_modules_and_moves_lessons_between_modules(): void
    {
        $one = $this->lesson($this->moduleA, 'Un', 1);
        $two = $this->lesson($this->moduleA, 'Deux', 2);
        $three = $this->lesson($this->moduleB, 'Trois', 1);

        $this->curriculum()
            ->call('reorderModules', [$this->moduleB->id, $this->moduleA->id])
            ->call('reorderLessons', $this->moduleB->id, [$two->id, $three->id])
            ->call('reorderLessons', $this->moduleA->id, [$one->id]);

        $this->assertSame(1, $this->moduleB->fresh()->position);
        $this->assertSame($this->moduleB->id, $two->fresh()->formation_module_id);
        $this->assertSame(['Deux', 'Trois', 'Un'], $this->formation->lessons()->pluck('title')->all());
    }

    public function test_reordering_ignores_ids_from_another_formation(): void
    {
        $other = Formation::create(['title' => 'Autre', 'category' => 'X', 'price' => 0, 'status' => 'publiee']);
        $otherModule = $other->modules()->create(['title' => 'M', 'position' => 1]);
        $foreign = Lesson::create(['formation_id' => $other->id, 'formation_module_id' => $otherModule->id, 'title' => 'Étrangère', 'type' => 'video', 'position' => 1]);

        $this->curriculum()->call('reorderLessons', $this->moduleA->id, [$foreign->id]);
        $this->assertSame($otherModule->id, $foreign->fresh()->formation_module_id);

        $this->curriculum()->call('reorderLessons', $otherModule->id, [])->assertStatus(404);
    }

    public function test_an_admin_grants_and_revokes_access_manually(): void
    {
        $learner = User::factory()->create(['name' => 'Aya Traoré']);

        Livewire::actingAs($this->admin)->test(EnrollmentsRelationManager::class, ['ownerRecord' => $this->formation, 'pageClass' => EditFormation::class])
            ->callAction(TestAction::make('grantAccess')->table(), ['user_id' => $learner->id])
            ->assertHasNoFormErrors();

        $enrollment = Enrollment::where('user_id', $learner->id)->where('formation_id', $this->formation->id)->firstOrFail();
        $this->assertSame(EnrollmentStatus::Validee, $enrollment->status);
        $this->assertTrue($learner->fresh()->isEnrolledIn($this->formation));

        Livewire::actingAs($this->admin)->test(EnrollmentsRelationManager::class, ['ownerRecord' => $this->formation, 'pageClass' => EditFormation::class])
            ->callAction(TestAction::make('revokeAccess')->table($enrollment));

        $this->assertFalse($learner->fresh()->isEnrolledIn($this->formation));
        $this->assertDatabaseHas('activity_log', ['description' => 'Accès retiré']);
    }

    public function test_the_existing_lessons_were_moved_into_a_default_module_by_the_migration(): void
    {
        // Une leçon créée sans module (ancien écran) rejoint automatiquement le dernier module.
        $lesson = Lesson::create(['formation_id' => $this->formation->id, 'title' => 'Sans module', 'type' => 'video', 'position' => 9]);

        $this->assertSame($this->moduleB->id, $lesson->formation_module_id);
    }

    public function test_the_cover_upload_replaces_and_cleans_the_old_file(): void
    {
        Storage::disk('public')->put('formations/ancienne.jpg', 'x');
        $this->formation->update(['image_path' => 'formations/ancienne.jpg']);

        Livewire::actingAs($this->admin)->test(EditFormation::class, ['record' => $this->formation->getRouteKey()])
            ->fillForm(['image_path' => [UploadedFile::fake()->image('nouvelle.jpg')]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNotSame('formations/ancienne.jpg', $this->formation->fresh()->image_path);
        Storage::disk('public')->assertMissing('formations/ancienne.jpg');
    }
}
