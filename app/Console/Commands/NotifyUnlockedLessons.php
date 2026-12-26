<?php

namespace App\Console\Commands;

use App\Enums\EnrollmentStatus;
use App\Enums\FormationStatus;
use App\Models\Formation;
use App\Models\Lesson;
use App\Notifications\LessonsUnlockedNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Prévient chaque apprenant quand une leçon à ouverture programmée (`drip_days`) s'ouvre pour
 * lui — même calcul que `App\Support\Curriculum::lock()` : date d'inscription (début de
 * journée) + N jours.
 *
 * Planifiée chaque matin. Regarde les ouvertures des 3 derniers jours (une exécution manquée
 * n'oublie personne) et ne notifie jamais deux fois la même ouverture : la notification garde
 * la formation et la date d'ouverture, vérifiées avant l'envoi.
 */
class NotifyUnlockedLessons extends Command
{
    protected $signature = 'formations:notify-unlocked-lessons';

    protected $description = 'Notifie les apprenants des leçons à ouverture programmée qui viennent de s\'ouvrir';

    private const CATCH_UP_DAYS = 3;

    public function handle(): int
    {
        $today = now()->startOfDay();
        $sent = 0;

        $formations = Formation::query()
            ->where('status', FormationStatus::Publiee)
            ->whereHas('lessons', fn ($q) => $q->where('drip_days', '>', 0))
            ->get();

        foreach ($formations as $formation) {
            /** @var \Illuminate\Support\Collection<int, Lesson> $dripLessons */
            $dripLessons = $formation->lessons()->visible()->where('drip_days', '>', 0)->get();
            if ($dripLessons->isEmpty()) {
                continue;
            }

            $formation->enrollments()
                ->where('status', EnrollmentStatus::Validee)
                ->with('user')
                ->chunkById(200, function ($enrollments) use ($formation, $dripLessons, $today, &$sent): void {
                    foreach ($enrollments as $enrollment) {
                        if (! $enrollment->user?->isActive()) {
                            continue;
                        }

                        $start = Carbon::parse($enrollment->enrolled_at ?? $enrollment->created_at)->startOfDay();

                        $byDay = $dripLessons
                            ->groupBy(fn (Lesson $lesson) => $start->copy()->addDays($lesson->drip_days)->toDateString())
                            ->filter(fn ($lessons, string $day) => $day <= $today->toDateString()
                                && $day > $today->copy()->subDays(self::CATCH_UP_DAYS)->toDateString());

                        foreach ($byDay as $day => $lessons) {
                            $already = $enrollment->user->notifications()
                                ->where('type', LessonsUnlockedNotification::class)
                                ->where('data->formation_id', $formation->id)
                                ->where('data->unlocked_on', $day)
                                ->exists();

                            if (! $already) {
                                $enrollment->user->notify(new LessonsUnlockedNotification($formation, $lessons->values(), $day));
                                $sent++;
                            }
                        }
                    }
                });
        }

        $this->info("Notifications envoyées : {$sent}.");

        return self::SUCCESS;
    }
}
