<?php

namespace App\Livewire\Learner;

use App\Enums\EnrollmentStatus;
use App\Models\Certificate;
use App\Models\Formation;
use App\Models\Lesson;
use App\Models\LessonComment;
use App\Models\QuizAttempt;
use App\Support\Curriculum;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Lecteur de cours (façon systeme.io) : programme par modules à gauche (coches, cadenas,
 * barre de progression), leçon au centre (vidéo / PDF / contenu riche / quiz), ressources,
 * « Marquer comme terminé », commentaires, certificat à 100 %.
 *
 * Les verrous (diffusion programmée, accès séquentiel) viennent tous de App\Support\Curriculum
 * — la même règle protège les routes des médias.
 */
#[Layout('components.layouts.learner')]
class CourseViewer extends Component
{
    use AuthorizesRequests;

    public Formation $formation;

    public ?int $currentLessonId = null;

    /** @var array<int|string, int|string> index de question => index de réponse */
    public array $answers = [];

    /** @var array{score: int, passed: bool, correct: array<int, bool>}|null */
    public ?array $quizResult = null;

    public string $comment = '';

    public function mount(Formation $formation): void
    {
        $this->authorize('follow', $formation);

        $this->formation = $formation;

        // Une formation gratuite consultée directement crée l'inscription (suivi + tableau de bord).
        if ($formation->isFree()) {
            $formation->enrollments()->firstOrCreate(
                ['user_id' => auth()->id()],
                ['status' => EnrollmentStatus::Validee, 'enrolled_at' => now()],
            );
        }

        $curriculum = $this->curriculum();
        $requested = $curriculum->find((int) request()->query('lecon'));

        $this->currentLessonId = ($requested && $curriculum->isUnlocked($requested) ? $requested : $curriculum->resumeLesson())?->id;
    }

    private function curriculum(): Curriculum
    {
        return Curriculum::for($this->formation, auth()->user());
    }

    private function currentLesson(Curriculum $curriculum): ?Lesson
    {
        return $curriculum->find($this->currentLessonId);
    }

    private function resetLessonState(): void
    {
        $this->reset('answers', 'quizResult', 'comment');
        $this->resetValidation();
    }

    public function select(int $lessonId): void
    {
        $curriculum = $this->curriculum();
        $lesson = $curriculum->find($lessonId);

        if ($lesson && $curriculum->isUnlocked($lesson)) {
            $this->currentLessonId = $lesson->id;
            $this->resetLessonState();
        }
    }

    public function go(string $direction): void
    {
        $curriculum = $this->curriculum();
        $current = $this->currentLesson($curriculum);
        if (! $current) {
            return;
        }

        $target = $direction === 'prev' ? $curriculum->previous($current) : $curriculum->next($current);

        if ($target && $curriculum->isUnlocked($target)) {
            $this->currentLessonId = $target->id;
            $this->resetLessonState();
        }
    }

    public function toggleComplete(): void
    {
        $curriculum = $this->curriculum();
        $lesson = $this->currentLesson($curriculum);

        // Un quiz se valide en le réussissant, jamais d'un clic.
        if (! $lesson || ! $curriculum->isUnlocked($lesson) || ($lesson->isQuiz() && $lesson->quizQuestions())) {
            return;
        }

        if ($curriculum->isDone($lesson)) {
            $curriculum->markUndone($lesson);

            return;
        }

        // On reste sur la leçon (coche visible) ; le bouton « Suivante » passe au premier plan.
        $curriculum->markDone($lesson);
        $this->afterProgress($curriculum);
    }

    public function submitQuiz(): void
    {
        $curriculum = $this->curriculum();
        $lesson = $this->currentLesson($curriculum);
        abort_unless($lesson && $lesson->isQuiz() && $curriculum->isUnlocked($lesson), 403);

        $questions = $lesson->quizQuestions();
        $rules = [];
        foreach (array_keys($questions) as $i) {
            $rules["answers.$i"] = ['required', 'integer', 'min:0', 'max:'.(count($questions[$i]['options']) - 1)];
        }
        $this->validate($rules, ['answers.*.required' => 'Choisissez une réponse.']);

        $key = 'quiz-attempt:'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages(['answers' => 'Trop de tentatives — réessayez dans une minute.']);
        }
        RateLimiter::hit($key, 60);

        $result = $lesson->gradeQuiz($this->answers);

        QuizAttempt::create([
            'lesson_id' => $lesson->id,
            'user_id' => auth()->id(),
            'answers' => $this->answers,
            'score' => $result['score'],
            'passed' => $result['passed'],
        ]);

        if ($result['passed']) {
            $curriculum->markDone($lesson);
            $this->afterProgress($curriculum);
        }

        $this->quizResult = $result;
    }

    public function retryQuiz(): void
    {
        $this->reset('answers', 'quizResult');
        $this->resetValidation();
    }

    public function postComment(): void
    {
        $curriculum = $this->curriculum();
        $lesson = $this->currentLesson($curriculum);
        abort_unless($lesson && $lesson->comments_enabled && $curriculum->isUnlocked($lesson), 403);

        $this->validate(
            ['comment' => ['required', 'string', 'min:2', 'max:'.LessonComment::MAX_LENGTH]],
            [],
            ['comment' => 'commentaire'],
        );

        $key = 'lesson-comment:'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['comment' => 'Vous publiez beaucoup — patientez une minute.']);
        }
        RateLimiter::hit($key, 60);

        $lesson->comments()->create(['user_id' => auth()->id(), 'body' => trim($this->comment)]);

        $this->reset('comment');
        $this->dispatch('notify', message: 'Commentaire publié.');
    }

    private function afterProgress(Curriculum $curriculum): void
    {
        if ($curriculum->isComplete() && Certificate::issueIfEligible(auth()->user(), $this->formation)?->wasRecentlyCreated) {
            $this->dispatch('notify', message: 'Félicitations, votre certificat est prêt !');
        }
    }

    public function render()
    {
        $user = auth()->user();
        $curriculum = $this->curriculum();
        $current = $this->currentLesson($curriculum);
        $lock = $current ? $curriculum->lock($current) : null;

        return view('livewire.learner.course-viewer', [
            'curriculum' => $curriculum,
            'current' => $current,
            'lock' => $lock,
            'progress' => $curriculum->progress(),
            'isComplete' => $curriculum->isComplete(),
            'certificate' => $this->formation->certificate_enabled
                ? $user->certificates()->where('formation_id', $this->formation->id)->first()
                : null,
            'previous' => $current ? $curriculum->previous($current) : null,
            'next' => $current ? $curriculum->next($current) : null,
            'lastAttempt' => $current?->isQuiz()
                ? QuizAttempt::where('lesson_id', $current->id)->where('user_id', $user->id)->latest('id')->first()
                : null,
            'comments' => $current?->comments_enabled
                ? $current->comments()->whereNull('parent_id')->visible()
                    ->with(['user', 'replies' => fn ($q) => $q->visible()->with('user')])
                    ->latest()->limit(50)->get()
                : collect(),
        ]);
    }
}
