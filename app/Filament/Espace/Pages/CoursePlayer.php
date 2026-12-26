<?php

namespace App\Filament\Espace\Pages;

use App\Filament\Espace\Support\EspacePage;
use App\Models\Certificate;
use App\Models\Formation;
use App\Models\Lesson;
use App\Models\LessonComment;
use App\Models\QuizAttempt;
use App\Support\Curriculum;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;

/**
 * Lecteur de cours façon systeme.io (`/mon-espace/formations/{formation}?lecon=…`) :
 * programme par modules (coches, cadenas, progression), leçon (vidéo / PDF / texte riche /
 * quiz), ressources, « Marquer comme terminée », commentaires, certificat à 100 %.
 *
 * Tous les verrous (ouverture programmée, accès séquentiel) viennent de
 * `App\Support\Curriculum` — la même règle protège les routes des médias, un cadenas n'est
 * donc jamais seulement visuel.
 */
class CoursePlayer extends EspacePage
{
    use AuthorizesRequests;

    protected static ?string $slug = 'formations/{formation}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.espace.pages.course-player';

    public Formation $formation;

    /** Leçon affichée — dans l'URL (`?lecon=12`) pour un lien direct ou un rechargement. */
    #[Url(as: 'lecon', history: true)]
    public ?int $currentLessonId = null;

    /** @var array<int|string, int|string> index de question => index de réponse */
    public array $answers = [];

    /** @var array{score: int, passed: bool, correct: array<int, bool>}|null */
    public ?array $quizResult = null;

    public string $comment = '';

    public function mount(Formation $formation): void
    {
        $this->guardAccess($formation);

        $this->formation = $formation;

        // Une formation gratuite ouverte directement crée l'inscription (suivi + tableau de bord).
        if ($formation->isFree()) {
            $formation->openFreeAccessFor(Auth::user());
        }

        $curriculum = $this->curriculum();
        $requested = $curriculum->find((int) ($this->currentLessonId ?: request()->query('lecon')));

        $this->currentLessonId = ($requested && $curriculum->isUnlocked($requested) ? $requested : $curriculum->resumeLesson())?->id;
    }

    /**
     * Pas d'accès : plutôt qu'une page d'erreur, on explique et on envoie au bon endroit —
     * paiement en vérification → « Mes formations » ; formation à acheter (ou accès expiré à
     * renouveler) → page de paiement. 403 seulement s'il n'y a vraiment rien à faire.
     */
    private function guardAccess(Formation $formation): void
    {
        $user = Auth::user();

        if (Gate::forUser($user)->allows('follow', $formation)) {
            return;
        }

        if ($user->hasPendingPaymentFor($formation)) {
            Notification::make()
                ->title('Paiement en cours de vérification')
                ->body('Votre accès à « '.$formation->title.' » s\'ouvrira dès que l\'équipe aura confirmé votre paiement.')
                ->info()
                ->send();

            throw new HttpResponseException(redirect(Catalog::getUrl(['onglet' => 'mes-formations'])));
        }

        if (Gate::forUser($user)->allows('enroll', $formation)) {
            $expired = $formation->enrollments()->where('user_id', $user->id)->get()->contains(fn ($e) => $e->isExpired());

            Notification::make()
                ->title($expired ? 'Votre accès à cette formation a expiré' : 'Cette formation est payante')
                ->body($expired ? 'Renouvelez votre accès pour reprendre là où vous en étiez — votre progression est conservée.' : 'Obtenez l\'accès pour commencer.')
                ->warning()
                ->send();

            throw new HttpResponseException(redirect(FormationCheckout::getUrl(['formation' => $formation])));
        }

        abort(403);
    }

    public function getTitle(): string|Htmlable
    {
        return $this->formation->title;
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            Catalog::getUrl() => 'Mes formations',
            $this->formation->title,
        ];
    }

    private function curriculum(): Curriculum
    {
        return Curriculum::for($this->formation, Auth::user());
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

        $key = 'quiz-attempt:'.Auth::id();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages(['answers' => 'Trop de tentatives — réessayez dans une minute.']);
        }
        RateLimiter::hit($key, 60);

        $result = $lesson->gradeQuiz($this->answers);

        QuizAttempt::create([
            'lesson_id' => $lesson->id,
            'user_id' => Auth::id(),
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

        $key = 'lesson-comment:'.Auth::id();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['comment' => 'Vous publiez beaucoup — patientez une minute.']);
        }
        RateLimiter::hit($key, 60);

        $lesson->comments()->create(['user_id' => Auth::id(), 'body' => trim($this->comment)]);

        $this->reset('comment');
        Notification::make()->title('Commentaire publié.')->success()->send();
    }

    private function afterProgress(Curriculum $curriculum): void
    {
        if ($curriculum->isComplete() && Certificate::issueIfEligible(Auth::user(), $this->formation)?->wasRecentlyCreated) {
            Notification::make()->title('Félicitations, votre certificat est prêt !')->success()->send();
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        $curriculum = $this->curriculum();
        $current = $this->currentLesson($curriculum);

        return [
            'user' => $user,
            'isPreview' => $user->isAdmin(),
            'curriculum' => $curriculum,
            'lessons' => $curriculum->lessons(),
            'current' => $current,
            'lock' => $current ? $curriculum->lock($current) : null,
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
        ];
    }
}
