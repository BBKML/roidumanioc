<?php

namespace App\Support;

use App\Enums\EnrollmentAccess;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Le programme d'une formation tel qu'UN apprenant le voit : modules et leçons visibles,
 * leçons terminées, verrous et progression. Point de vérité unique, utilisé par le lecteur
 * de cours ET par les routes qui servent les médias (une vidéo verrouillée ne doit pas être
 * lisible en devinant son URL).
 *
 * Trois verrous possibles, comme sur systeme.io :
 *  - accès partiel (`enrollments.access_type` = partiel) : seuls les modules choisis par
 *    l'admin (`enrollments.module_ids`) sont ouverts ;
 *  - diffusion programmée (« drip ») : `lessons.drip_days` jours après l'ouverture de
 *    l'accès — sauf accès « complet », qui ouvre tout sans attente ;
 *  - accès séquentiel (`formations.sequential_access`) : terminer la leçon précédente d'abord.
 *
 * Seule une inscription ACTIVE (validée, non expirée — `Enrollment::scopeActive()`) compte.
 *
 * Un administrateur voit tout, sans verrou (aperçu du cours).
 */
final class Curriculum
{
    /** @var Collection<int, Lesson> */
    private Collection $lessons;

    /** @var Collection<int, FormationModule> */
    private Collection $modules;

    /** @var Collection<int, int> */
    private Collection $doneIds;

    private ?Carbon $enrolledAt = null;

    private EnrollmentAccess $access = EnrollmentAccess::Progressif;

    /** @var list<int>|null modules ouverts d'un accès partiel */
    private ?array $moduleIds = null;

    private bool $preview;

    private function __construct(private readonly Formation $formation, private readonly ?User $user)
    {
        $this->preview = (bool) $user?->isAdmin();

        $this->modules = $formation->modules()
            ->where('is_active', true)
            ->with(['lessons' => fn ($q) => $q->where('is_active', true)->with('attachments')])
            ->get();

        $this->lessons = $this->modules->flatMap(fn (FormationModule $m) => $m->lessons)->values();

        $this->doneIds = $user
            ? $user->lessonProgress()->whereIn('lesson_id', $this->lessons->pluck('id'))->pluck('lesson_id')
            : collect();

        if ($user) {
            $enrollment = $formation->enrollments()
                ->where('user_id', $user->id)
                ->active()
                ->first();
            $this->enrolledAt = $enrollment ? Carbon::parse($enrollment->enrolled_at ?? $enrollment->created_at) : null;
            $this->access = $enrollment?->access_type ?? EnrollmentAccess::Progressif;
            $this->moduleIds = $this->access === EnrollmentAccess::Partiel
                ? array_map('intval', $enrollment->module_ids ?? [])
                : null;
        }
    }

    public static function for(Formation $formation, ?User $user): self
    {
        return new self($formation, $user);
    }

    public function formation(): Formation
    {
        return $this->formation;
    }

    /** @return Collection<int, FormationModule> modules actifs, chacun avec ses leçons visibles */
    public function modules(): Collection
    {
        return $this->modules;
    }

    /** @return Collection<int, Lesson> leçons visibles, dans l'ordre du programme */
    public function lessons(): Collection
    {
        return $this->lessons;
    }

    public function find(?int $lessonId): ?Lesson
    {
        return $lessonId ? $this->lessons->firstWhere('id', $lessonId) : null;
    }

    public function contains(Lesson $lesson): bool
    {
        return $this->lessons->contains('id', $lesson->id);
    }

    public function isDone(Lesson $lesson): bool
    {
        return $this->doneIds->contains($lesson->id);
    }

    /** @return Collection<int, int> */
    public function doneIds(): Collection
    {
        return $this->doneIds;
    }

    /**
     * Pourquoi la leçon est fermée, ou null si elle est ouverte.
     *
     * @return array{reason: 'partial'}|array{reason: 'drip', until: Carbon}|array{reason: 'sequential', after: Lesson}|null
     */
    public function lock(Lesson $lesson): ?array
    {
        if ($this->preview) {
            return null;
        }

        if ($this->moduleIds !== null && ! in_array((int) $lesson->formation_module_id, $this->moduleIds, true)) {
            return ['reason' => 'partial'];
        }

        if ($lesson->drip_days && $this->access !== EnrollmentAccess::Complet) {
            // Sans inscription datée (cas limite), on part d'aujourd'hui : jamais ouvert « par défaut ».
            $until = ($this->enrolledAt ?? now())->copy()->startOfDay()->addDays($lesson->drip_days);
            if ($until->isFuture()) {
                return ['reason' => 'drip', 'until' => $until];
            }
        }

        if ($this->formation->sequential_access) {
            // La leçon précédente PARMI celles de son accès : en accès partiel, une leçon d'un
            // module non ouvert ne doit jamais bloquer la suite (elle ne pourrait pas être terminée).
            $reachable = $this->moduleIds === null
                ? $this->lessons
                : $this->lessons->filter(fn (Lesson $l) => in_array((int) $l->formation_module_id, $this->moduleIds, true))->values();
            $index = $reachable->search(fn (Lesson $l) => $l->id === $lesson->id);
            $previous = $index ? $reachable->get($index - 1) : null;
            if ($previous && ! $this->isDone($previous)) {
                return ['reason' => 'sequential', 'after' => $previous];
            }
        }

        return null;
    }

    /** Texte court d'un verrou (infobulle du programme). */
    public static function lockHint(array $lock): string
    {
        return match ($lock['reason']) {
            'partial' => 'Hors de votre accès',
            'drip' => 'Disponible le '.$lock['until']->translatedFormat('d F'),
            default => 'Terminez d\'abord « '.$lock['after']->title.' »',
        };
    }

    public function isUnlocked(Lesson $lesson): bool
    {
        return $this->lock($lesson) === null;
    }

    /** La leçon fait partie du programme visible ET elle est ouverte pour cet apprenant. */
    public function canAccess(Lesson $lesson): bool
    {
        return $this->preview || ($this->contains($lesson) && $this->isUnlocked($lesson));
    }

    /** Première leçon ouverte non terminée — là où l'apprenant reprend. */
    public function resumeLesson(): ?Lesson
    {
        return $this->lessons->first(fn (Lesson $l) => ! $this->isDone($l) && $this->isUnlocked($l))
            ?? $this->lessons->first(fn (Lesson $l) => $this->isUnlocked($l))
            ?? $this->lessons->first();
    }

    public function previous(Lesson $lesson): ?Lesson
    {
        $index = $this->lessons->search(fn (Lesson $l) => $l->id === $lesson->id);

        return $index ? $this->lessons->get($index - 1) : null;
    }

    public function next(Lesson $lesson): ?Lesson
    {
        $index = $this->lessons->search(fn (Lesson $l) => $l->id === $lesson->id);

        return $index === false ? null : $this->lessons->get($index + 1);
    }

    public function position(Lesson $lesson): int
    {
        return (int) $this->lessons->search(fn (Lesson $l) => $l->id === $lesson->id) + 1;
    }

    /** @return array{done: int, total: int, pct: int} */
    public function progress(): array
    {
        $total = $this->lessons->count();
        $done = $this->doneIds->count();

        return ['done' => $done, 'total' => $total, 'pct' => $total ? (int) round($done / $total * 100) : 0];
    }

    public function isComplete(): bool
    {
        $progress = $this->progress();

        return $progress['total'] > 0 && $progress['done'] >= $progress['total'];
    }

    /** Marque une leçon terminée (idempotent) — appelé aussi quand un quiz est réussi. */
    public function markDone(Lesson $lesson): void
    {
        if (! $this->user || $this->isDone($lesson)) {
            return;
        }

        $this->user->lessonProgress()->firstOrCreate(['lesson_id' => $lesson->id], ['completed_at' => now()]);
        $this->doneIds->push($lesson->id);
    }

    public function markUndone(Lesson $lesson): void
    {
        if (! $this->user) {
            return;
        }

        $this->user->lessonProgress()->where('lesson_id', $lesson->id)->delete();
        $this->doneIds = $this->doneIds->reject(fn ($id) => $id === $lesson->id)->values();
    }
}
