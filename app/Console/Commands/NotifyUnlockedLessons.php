<?php

namespace App\Console\Commands;

use App\Enums\EnrollmentAccess;
use App\Enums\FormationStatus;
use App\Mail\LessonsUnlockedMail;
use App\Models\Formation;
use App\Models\Lesson;
use App\Models\User;
use App\Notifications\LessonsUnlockedNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

/**
 * Prévient chaque apprenant quand une leçon à ouverture programmée (`drip_days`) s'ouvre pour
 * lui — même calcul que `App\Support\Curriculum::lock()` : date d'inscription (début de
 * journée) + N jours.
 *
 * Planifiée chaque matin. Regarde les ouvertures des 3 derniers jours (une exécution manquée
 * n'oublie personne) et ne notifie jamais deux fois la même ouverture : la notification garde
 * la formation et la date d'ouverture, vérifiées avant l'envoi.
 *
 * Seuls les accès en cours comptent (inscription validée, non expirée). Un accès « complet »
 * n'a rien à attendre (tout est ouvert dès le départ) ; un accès « partiel » n'est prévenu que
 * pour les leçons de ses modules. Cloche toujours, e-mail en plus si l'apprenant en a un.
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
            /** @var Collection<int, Lesson> $dripLessons */
            $dripLessons = $formation->lessons()->visible()->where('drip_days', '>', 0)->get();
            if ($dripLessons->isEmpty()) {
                continue;
            }

            $formation->enrollments()
                ->active()
                ->where('access_type', '!=', EnrollmentAccess::Complet->value)
                ->with('user')
                ->chunkById(200, function ($enrollments) use ($formation, $dripLessons, $today, &$sent): void {
                    foreach ($enrollments as $enrollment) {
                        if (! $enrollment->user?->isActive()) {
                            continue;
                        }

                        $start = Carbon::parse($enrollment->enrolled_at ?? $enrollment->created_at)->startOfDay();

                        $reachable = $enrollment->access_type === EnrollmentAccess::Partiel
                            ? $dripLessons->whereIn('formation_module_id', $enrollment->module_ids ?? [])
                            : $dripLessons;

                        $byDay = $reachable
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
                                $this->mail($enrollment->user, $formation, $lessons->values());
                                $sent++;
                            }
                        }
                    }
                });
        }

        $this->info("Notifications envoyées : {$sent}.");

        return self::SUCCESS;
    }

    /** @param  Collection<int, Lesson>  $lessons */
    private function mail(User $user, Formation $formation, $lessons): void
    {
        if (blank($user->email)) {
            return;
        }

        try {
            Mail::to($user->email)->send(new LessonsUnlockedMail($user, $formation, $lessons));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
