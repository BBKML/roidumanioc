<?php

namespace Tests\Feature\Learner;

use App\Enums\EnrollmentStatus;
use App\Filament\Resources\LessonComments\Pages\ListLessonComments;
use App\Livewire\Learner\Catalog;
use App\Livewire\Learner\CourseViewer;
use App\Models\Certificate;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\Lesson;
use App\Models\User;
use App\Notifications\LessonCommentRepliedNotification;
use App\Support\RichText;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Lecteur de cours façon systeme.io : modules, verrous, quiz, commentaires, certificat. */
class CoursePlayerTest extends TestCase
{
    use RefreshDatabase;

    private User $learner;

    private Formation $formation;

    private FormationModule $module;

    protected function setUp(): void
    {
        parent::setUp();

        $this->learner = User::factory()->create();
        $this->formation = Formation::create(['title' => 'Culture intensive', 'category' => 'Culture', 'price' => 15000, 'status' => 'publiee']);
        $this->module = $this->formation->modules()->create(['title' => 'Les bases', 'position' => 1]);
        $this->formation->enrollments()->create(['user_id' => $this->learner->id, 'status' => EnrollmentStatus::Validee, 'enrolled_at' => now()]);
    }

    private function lesson(string $title, int $position, array $extra = [], ?FormationModule $module = null): Lesson
    {
        return Lesson::create([
            'formation_id' => $this->formation->id, 'formation_module_id' => ($module ?? $this->module)->id,
            'title' => $title, 'type' => 'video', 'position' => $position, ...$extra,
        ]);
    }

    private function player()
    {
        return Livewire::actingAs($this->learner)->test(CourseViewer::class, ['formation' => $this->formation]);
    }

    private function quiz(): Lesson
    {
        return $this->lesson('Quiz final', 9, [
            'type' => 'quiz',
            'quiz_pass_percent' => 100,
            'quiz_questions' => [
                ['question' => 'Saison de plantation ?', 'explanation' => 'Le sol doit être humide.', 'options' => [
                    ['text' => 'Saison des pluies', 'is_correct' => true], ['text' => 'Saison sèche', 'is_correct' => false],
                ]],
                ['question' => 'Longueur d\'une bouture ?', 'options' => [
                    ['text' => '5 cm', 'is_correct' => false], ['text' => '20 à 25 cm', 'is_correct' => true],
                ]],
            ],
        ]);
    }

    public function test_the_player_shows_modules_and_hides_inactive_content(): void
    {
        $this->lesson('Préparer le sol', 1);
        $this->lesson('Brouillon caché', 2, ['is_active' => false]);
        $hiddenModule = $this->formation->modules()->create(['title' => 'Module en préparation', 'position' => 2, 'is_active' => false]);
        $this->lesson('Dans un module caché', 1, [], $hiddenModule);

        $this->actingAs($this->learner)->get(route('learner.course', $this->formation))
            ->assertOk()
            ->assertSee('Les bases')
            ->assertSee('Préparer le sol')
            ->assertDontSee('Brouillon caché')
            ->assertDontSee('Module en préparation')
            ->assertDontSee('Dans un module caché');

        $this->assertSame(1, $this->formation->progressFor($this->learner)['total']);
    }

    public function test_a_dripped_lesson_stays_locked_until_its_day_even_by_url(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('lesson-videos/v.mp4', 'video');
        $first = $this->lesson('Jour 1', 1);
        $later = $this->lesson('Semaine 2', 2, ['drip_days' => 7, 'video_provider' => 'upload', 'video_path' => 'lesson-videos/v.mp4', 'video_disk' => 'local']);

        $this->player()
            ->assertSee('Semaine 2')
            ->call('select', $later->id)
            ->assertSet('currentLessonId', $first->id);

        $this->actingAs($this->learner)->get(route('lessons.video', $later))->assertForbidden();

        $this->travel(8)->days();

        $this->player()->call('select', $later->id)->assertSet('currentLessonId', $later->id);
        $this->actingAs($this->learner)->get(route('lessons.video', $later))->assertOk();
    }

    public function test_sequential_access_requires_finishing_the_previous_lesson(): void
    {
        $this->formation->update(['sequential_access' => true]);
        $first = $this->lesson('Un', 1);
        $second = $this->lesson('Deux', 2);

        $this->player()
            ->call('select', $second->id)->assertSet('currentLessonId', $first->id)
            ->call('toggleComplete')                       // termine « Un »…
            ->call('go', 'next')                           // …ce qui ouvre « Deux »
            ->assertSet('currentLessonId', $second->id);
    }

    public function test_the_admin_previews_without_any_lock(): void
    {
        $this->formation->update(['sequential_access' => true]);
        $this->lesson('Un', 1);
        $second = $this->lesson('Deux', 2, ['drip_days' => 30]);
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(CourseViewer::class, ['formation' => $this->formation])
            ->assertSee('Aperçu administrateur')
            ->call('select', $second->id)
            ->assertSet('currentLessonId', $second->id);
    }

    public function test_a_quiz_validates_the_lesson_only_when_passed(): void
    {
        $quiz = $this->quiz();

        $component = $this->player()->call('select', $quiz->id);

        // Un quiz ne se « coche » pas à la main.
        $component->call('toggleComplete');
        $this->assertFalse($quiz->completedBy($this->learner));

        $component->set('answers', [0 => 0, 1 => 0])->call('submitQuiz')
            ->assertSet('quizResult.score', 50)
            ->assertSet('quizResult.passed', false)
            ->assertSee('Le sol doit être humide.');
        $this->assertFalse($quiz->completedBy($this->learner));

        $component->call('retryQuiz')->set('answers', [0 => 0, 1 => 1])->call('submitQuiz')
            ->assertSet('quizResult.passed', true);
        $this->assertTrue($quiz->completedBy($this->learner));
        $this->assertSame(2, $quiz->quizAttempts()->where('user_id', $this->learner->id)->count());
    }

    public function test_every_quiz_question_must_be_answered(): void
    {
        $quiz = $this->quiz();

        $this->player()->call('select', $quiz->id)
            ->set('answers', [0 => 0])
            ->call('submitQuiz')
            ->assertHasErrors(['answers.1']);
    }

    public function test_learners_comment_when_enabled_and_html_is_escaped(): void
    {
        $lesson = $this->lesson('Avec questions', 1, ['comments_enabled' => true]);

        $this->player()
            ->set('comment', '<script>alert(1)</script> Combien de boutures par hectare ?')
            ->call('postComment')
            ->assertHasNoErrors()
            ->assertSee('Combien de boutures par hectare ?')
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->assertSame(1, $lesson->comments()->count());
    }

    public function test_commenting_is_refused_when_disabled(): void
    {
        $this->lesson('Sans questions', 1);

        $this->player()->set('comment', 'Bonjour')->call('postComment')->assertForbidden();
    }

    public function test_the_team_reply_is_shown_and_notifies_the_learner(): void
    {
        Notification::fake();
        $lesson = $this->lesson('Avec questions', 1, ['comments_enabled' => true]);
        $question = $lesson->comments()->create(['user_id' => $this->learner->id, 'body' => 'Quel engrais ?']);
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(ListLessonComments::class)
            ->assertCanSeeTableRecords([$question])
            ->callAction(TestAction::make('reply')->table($question), ['body' => 'Du compost bien mûr.']);

        Notification::assertSentTo($this->learner, LessonCommentRepliedNotification::class);

        $this->player()->assertSee('Du compost bien mûr.')->assertSee('Équipe');
    }

    public function test_a_hidden_comment_is_no_longer_shown(): void
    {
        $lesson = $this->lesson('Avec questions', 1, ['comments_enabled' => true]);
        $comment = $lesson->comments()->create(['user_id' => $this->learner->id, 'body' => 'Message déplacé']);
        $comment->hide(User::factory()->admin()->create());

        $this->player()->assertDontSee('Message déplacé');
    }

    public function test_the_certificate_is_issued_at_100_percent_when_enabled(): void
    {
        $this->formation->update(['certificate_enabled' => true]);
        $only = $this->lesson('Unique leçon', 1);

        $this->player()->call('select', $only->id)->call('toggleComplete');

        $certificate = Certificate::where('user_id', $this->learner->id)->firstOrFail();
        $this->assertSame($this->learner->name, $certificate->recipient_name);
        $this->assertMatchesRegularExpression('/^RDM-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $certificate->code);

        // Page publique de vérification, non indexée.
        auth()->logout();
        $this->get(route('certificates.show', $certificate))
            ->assertOk()
            ->assertSee($this->learner->name)
            ->assertSee('Culture intensive')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_no_certificate_when_disabled_or_unfinished(): void
    {
        $this->lesson('Un', 1);
        $this->lesson('Deux', 2);

        $this->player()->call('toggleComplete');
        $this->assertNull(Certificate::issueIfEligible($this->learner, $this->formation));

        $this->formation->update(['certificate_enabled' => true]);
        $this->assertNull(Certificate::issueIfEligible($this->learner, $this->formation));
    }

    public function test_an_unknown_certificate_code_is_a_404(): void
    {
        $this->get('/certificats/RDM-AAAA-BBBB')->assertNotFound();
    }

    public function test_rich_lesson_content_is_sanitized_and_legacy_text_kept(): void
    {
        $html = (string) RichText::toHtml('<p>Arrosez <strong>tôt</strong>.</p><script>alert(1)</script><a href="javascript:alert(1)">x</a>');
        $this->assertStringContainsString('<strong>tôt</strong>', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);

        $this->assertSame('Ligne 1<br />'."\n".'Ligne &lt;2&gt;', (string) RichText::toHtml("Ligne 1\nLigne <2>"));
    }

    public function test_the_catalog_splits_my_courses_and_explore(): void
    {
        $this->lesson('Un', 1);
        Formation::create(['title' => 'Transformation en attiéké', 'category' => 'Transformation', 'price' => 0, 'status' => 'publiee']);

        Livewire::actingAs($this->learner)->test(Catalog::class)
            ->assertSee('Culture intensive')
            ->assertSee('Commencer')
            ->assertDontSee('Transformation en attiéké')
            ->set('tab', 'explorer')
            ->assertSee('Transformation en attiéké')
            ->assertSee('Commencer gratuitement')
            ->assertDontSee('Culture intensive');
    }

    public function test_the_sales_page_shows_the_programme_but_never_the_lesson_content(): void
    {
        $this->formation->update([
            'subtitle' => 'De la bouture à la récolte',
            'learning_outcomes' => ['Choisir des boutures saines'],
            'faq' => [['question' => 'Faut-il un terrain ?', 'answer' => 'Non, pas pour commencer.']],
            'instructor_name' => 'Kouamé Yao',
        ]);
        $this->lesson('Préparer le sol', 1, ['content' => 'Secret réservé aux inscrits']);
        $this->lesson('Leçon masquée', 2, ['is_active' => false]);

        $this->get(route('formations.show', $this->formation))
            ->assertOk()
            ->assertSee('De la bouture à la récolte')
            ->assertSee('Choisir des boutures saines')
            ->assertSee('Les bases')
            ->assertSee('Préparer le sol')
            ->assertSee('Kouamé Yao')
            ->assertSee('Faut-il un terrain ?')
            ->assertDontSee('Leçon masquée')
            ->assertDontSee('Secret réservé aux inscrits');
    }
}
