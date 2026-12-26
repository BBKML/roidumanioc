<?php

namespace Tests\Feature\Learner;

use App\Models\Enrollment;
use App\Models\Formation;
use App\Models\Lesson;
use App\Models\User;
use App\Notifications\LessonsUnlockedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Contenu programmé : l'apprenant est prévenu (cloche) le jour où une leçon s'ouvre pour lui. */
class DripNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private Formation $formation;

    private User $learner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2027, 1, 10)->setTime(7, 0));

        $this->formation = Formation::create(['title' => 'Culture intensive', 'category' => 'Culture', 'price' => 0, 'status' => 'publiee']);
        $module = $this->formation->modules()->create(['title' => 'Les bases', 'position' => 1]);
        foreach ([['Bienvenue', null], ['Semaine 2 — la bouture', 7], ['Semaine 2 — le sol', 7], ['Semaine 3', 14]] as $i => [$title, $days]) {
            Lesson::create(['formation_id' => $this->formation->id, 'formation_module_id' => $module->id, 'title' => $title, 'type' => 'video', 'position' => $i + 1, 'drip_days' => $days]);
        }

        $this->learner = User::factory()->create();
    }

    private function enroll(User $user, string $date, string $status = 'validee'): void
    {
        Enrollment::create(['user_id' => $user->id, 'formation_id' => $this->formation->id, 'status' => $status, 'enrolled_at' => $date]);
    }

    public function test_lessons_opening_today_are_announced_once_grouped_by_formation(): void
    {
        $this->enroll($this->learner, '2027-01-03 18:30'); // + 7 jours = aujourd'hui

        $this->artisan('formations:notify-unlocked-lessons')->assertSuccessful();
        $this->artisan('formations:notify-unlocked-lessons')->assertSuccessful(); // relancée : pas de doublon

        $notifications = $this->learner->notifications()->where('type', LessonsUnlockedNotification::class)->get();
        $this->assertCount(1, $notifications);
        $this->assertSame('2 nouvelles leçons disponibles', $notifications->first()->data['title']);
        $this->assertStringContainsString('Culture intensive', $notifications->first()->data['message']);
        $this->assertStringContainsString('lecon=', $notifications->first()->data['url']);
    }

    public function test_a_missed_run_is_caught_up_but_old_or_future_openings_are_not(): void
    {
        $this->enroll($this->learner, '2027-01-02'); // + 7 = hier (rattrapé)
        $old = User::factory()->create();
        $this->enroll($old, '2026-12-01');           // ouvertures anciennes : déjà passées depuis longtemps
        $future = User::factory()->create();
        $this->enroll($future, '2027-01-08');        // + 7 = dans 5 jours

        $this->artisan('formations:notify-unlocked-lessons')->assertSuccessful();

        $this->assertSame(1, $this->learner->notifications()->count());
        $this->assertSame(0, $old->notifications()->count());
        $this->assertSame(0, $future->notifications()->count());
    }

    public function test_unpaid_enrollments_suspended_accounts_and_hidden_lessons_are_skipped(): void
    {
        $this->enroll($this->learner, '2027-01-03', 'paiement');
        $suspended = User::factory()->suspended()->create();
        $this->enroll($suspended, '2027-01-03');

        $this->artisan('formations:notify-unlocked-lessons')->assertSuccessful();
        $this->assertSame(0, $this->learner->notifications()->count());
        $this->assertSame(0, $suspended->notifications()->count());

        $active = User::factory()->create();
        $this->enroll($active, '2027-01-03');
        Lesson::where('drip_days', 7)->update(['is_active' => false]);

        $this->artisan('formations:notify-unlocked-lessons')->assertSuccessful();
        $this->assertSame(0, $active->notifications()->count());
    }
}
