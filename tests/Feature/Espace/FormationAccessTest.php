<?php

namespace Tests\Feature\Espace;

use App\Actions\Admin\DecidePayment;
use App\Enums\EnrollmentAccess;
use App\Enums\EnrollmentStatus;
use App\Filament\Espace\Pages\Catalog;
use App\Filament\Espace\Pages\CoursePlayer;
use App\Filament\Espace\Pages\FormationCheckout;
use App\Filament\Espace\Pages\MyPayments;
use App\Filament\Resources\Formations\Pages\EditFormation;
use App\Filament\Resources\Formations\Pages\ListFormations;
use App\Filament\Resources\Formations\RelationManagers\EnrollmentsRelationManager;
use App\Mail\FormationAccessGrantedMail;
use App\Mail\LessonsUnlockedMail;
use App\Mail\PaymentConfirmedMail;
use App\Models\Enrollment;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\Lesson;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\FormationAccessGrantedNotification;
use App\Notifications\PaymentConfirmedNotification;
use App\Notifications\PaymentRejectedNotification;
use App\Support\Curriculum;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

/**
 * Parcours d'achat d'une formation, types d'accès façon systeme.io (progressif / complet /
 * partiel), durée d'accès (expiration + renouvellement) et ajout manuel d'un élève.
 */
class FormationAccessTest extends EspaceTestCase
{
    private Formation $course;

    private FormationModule $moduleA;

    private FormationModule $moduleB;

    /** @var array<string, Lesson> */
    private array $lessons = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->course = Formation::create(['title' => 'Culture intensive', 'category' => 'Culture', 'price' => 15000, 'status' => 'publiee']);
        $this->moduleA = $this->course->modules()->create(['title' => 'Les bases', 'position' => 1]);
        $this->moduleB = $this->course->modules()->create(['title' => 'Aller plus loin', 'position' => 2]);

        foreach ([
            ['a1', $this->moduleA, 1, null],
            ['a2', $this->moduleA, 2, 7],
            ['b1', $this->moduleB, 1, null],
            ['b2', $this->moduleB, 2, null],
        ] as [$key, $module, $position, $drip]) {
            $this->lessons[$key] = Lesson::create([
                'formation_id' => $this->course->id, 'formation_module_id' => $module->id,
                'title' => 'Leçon '.$key, 'type' => 'video', 'position' => $position, 'drip_days' => $drip,
            ]);
        }
    }

    private function declarePayment(User $user, Formation $formation): Payment
    {
        $enrollment = Enrollment::updateOrCreate(
            ['user_id' => $user->id, 'formation_id' => $formation->id],
            ['status' => EnrollmentStatus::Paiement],
        );

        return Payment::create([
            'user_id' => $user->id,
            'payable_type' => Formation::class, 'payable_id' => $formation->id,
            'enrollment_id' => $enrollment->id, 'label' => 'Formation — '.$formation->title,
            'amount' => $formation->price, 'method' => 'wave', 'declared_amount' => $formation->price,
        ]);
    }

    // ---------------------------------------------------------------- page de vente

    public function test_a_member_who_has_not_bought_the_course_is_offered_to_buy_it_not_a_403(): void
    {
        $this->actingAs($this->learner)->get(route('formations.show', $this->course))->assertOk()
            ->assertSee(route('formations.start', $this->course), false)
            ->assertDontSee('Accéder à ma formation');

        $this->actingAs($this->learner)->get(route('formations.start', $this->course))
            ->assertRedirect(FormationCheckout::getUrl(['formation' => $this->course]));
    }

    public function test_the_sales_page_says_when_the_payment_is_being_verified(): void
    {
        $this->declarePayment($this->learner, $this->course);

        $this->actingAs($this->learner)->get(route('formations.show', $this->course))->assertOk()
            ->assertSee('Paiement en cours de vérification')
            ->assertDontSee(route('formations.start', $this->course), false);
    }

    public function test_a_buyer_goes_straight_to_the_course(): void
    {
        $this->course->enrollments()->create(['user_id' => $this->learner->id, 'status' => 'validee', 'enrolled_at' => now()]);

        $this->actingAs($this->learner)->get(route('formations.show', $this->course))
            ->assertSee('Accéder à ma formation')
            ->assertSee(CoursePlayer::getUrl(['formation' => $this->course]), false);
    }

    public function test_a_visitor_lands_on_the_sign_up_form_then_comes_back_to_the_payment(): void
    {
        $this->get(route('formations.start', $this->course))
            ->assertRedirect(Filament::getPanel('espace')->getRegistrationUrl());

        $this->assertSame(FormationCheckout::getUrl(['formation' => $this->course]), session('url.intended'));
    }

    // ---------------------------------------------------------------- redirections sans page d'erreur

    public function test_the_course_of_a_pending_payment_sends_back_to_my_formations(): void
    {
        $this->declarePayment($this->learner, $this->course);

        $this->actingAs($this->learner)->get(CoursePlayer::getUrl(['formation' => $this->course]))
            ->assertRedirect(Catalog::getUrl(['onglet' => 'mes-formations']));
    }

    public function test_the_checkout_of_a_course_already_bought_opens_the_course(): void
    {
        $this->course->enrollments()->create(['user_id' => $this->learner->id, 'status' => 'validee', 'enrolled_at' => now()]);

        $this->actingAs($this->learner)->get(FormationCheckout::getUrl(['formation' => $this->course]))
            ->assertRedirect(CoursePlayer::getUrl(['formation' => $this->course]));
    }

    public function test_my_formations_lists_a_course_whose_payment_is_being_verified(): void
    {
        $this->declarePayment($this->learner, $this->course);

        Livewire::actingAs($this->learner)->test(Catalog::class)
            ->assertSee('Culture intensive')
            ->assertSee('Paiement en vérification')
            ->assertSee('En attente de vérification');
    }

    // ---------------------------------------------------------------- décision sur le paiement

    public function test_the_member_is_told_in_the_bell_when_the_payment_is_confirmed_and_the_mail_opens_the_course(): void
    {
        $payment = $this->declarePayment($this->learner, $this->course);

        $this->assertTrue(DecidePayment::confirm($payment, $this->admin));

        $notification = $this->learner->notifications()->where('type', PaymentConfirmedNotification::class)->firstOrFail();
        $this->assertSame(CoursePlayer::getUrl(['formation' => $this->course]), $notification->data['url']);

        Mail::assertSent(PaymentConfirmedMail::class, function (PaymentConfirmedMail $mail) {
            return str_contains($mail->render(), e(CoursePlayer::getUrl(['formation' => $this->course])));
        });
    }

    public function test_a_phone_only_member_still_learns_that_the_payment_was_refused(): void
    {
        $phoneOnly = User::factory()->create(['email' => null, 'phone' => '0505050505']);
        $payment = $this->declarePayment($phoneOnly, $this->course);

        $this->assertTrue(DecidePayment::reject($payment, $this->admin, 'Montant introuvable'));

        $notification = $phoneOnly->notifications()->where('type', PaymentRejectedNotification::class)->firstOrFail();
        $this->assertStringContainsString('Montant introuvable', $notification->data['message']);
        $this->assertSame(MyPayments::getUrl(), $notification->data['url']);
    }

    // ---------------------------------------------------------------- durée d'accès

    public function test_access_expires_after_the_access_duration_and_can_be_renewed_without_relocking_lessons(): void
    {
        $this->course->update(['access_days' => 30]);
        $this->travelTo(now()->setDate(2027, 3, 1)->startOfDay());

        DecidePayment::confirm($this->declarePayment($this->learner, $this->course), $this->admin);
        $enrollment = $this->course->enrollments()->where('user_id', $this->learner->id)->first();
        $this->assertSame('2027-03-31', $enrollment->expires_at->toDateString());
        $this->assertTrue($this->learner->fresh()->can('follow', $this->course));

        $this->travel(31)->days();
        $this->assertFalse($this->learner->fresh()->can('follow', $this->course));
        $this->assertTrue($enrollment->fresh()->isExpired());

        $this->actingAs($this->learner)->get(CoursePlayer::getUrl(['formation' => $this->course]))
            ->assertRedirect(FormationCheckout::getUrl(['formation' => $this->course]));
        Livewire::actingAs($this->learner)->test(Catalog::class)
            ->assertSee('Accès expiré')
            ->assertSee('Renouveler mon accès');
        $this->actingAs($this->learner)->get(route('formations.show', $this->course))->assertSee('Renouveler mon accès');

        // Renouvellement : nouvelle période, mais la date de départ des leçons programmées ne bouge pas.
        DecidePayment::confirm($this->declarePayment($this->learner, $this->course), $this->admin);
        $enrollment->refresh();
        $this->assertSame('2027-03-01', $enrollment->enrolled_at->toDateString());
        $this->assertSame('2027-05-01', $enrollment->expires_at->toDateString());
        $this->assertTrue(Curriculum::for($this->course, $this->learner->fresh())->isUnlocked($this->lessons['a2']));
    }

    public function test_a_free_course_never_expires(): void
    {
        $free = $this->freeFormation();
        $free->update(['access_days' => 30]);

        $enrollment = $free->openFreeAccessFor($this->learner);

        $this->assertNull($enrollment->expires_at);
    }

    // ---------------------------------------------------------------- types d'accès

    public function test_a_complete_access_opens_scheduled_lessons_immediately(): void
    {
        $progressive = Enrollment::create(['user_id' => $this->learner->id, 'formation_id' => $this->course->id]);
        $progressive->grantManually(EnrollmentAccess::Progressif, null, null);
        $this->assertSame('drip', Curriculum::for($this->course, $this->learner)->lock($this->lessons['a2'])['reason']);

        $progressive->grantManually(EnrollmentAccess::Complet, null, null);
        $this->assertTrue(Curriculum::for($this->course, $this->learner)->isUnlocked($this->lessons['a2']));
    }

    public function test_a_partial_access_only_opens_the_chosen_modules_and_never_blocks_on_the_others(): void
    {
        $this->course->update(['sequential_access' => true]);
        Enrollment::create(['user_id' => $this->learner->id, 'formation_id' => $this->course->id])
            ->grantManually(EnrollmentAccess::Partiel, [$this->moduleB->id], null);

        $curriculum = Curriculum::for($this->course, $this->learner);

        $this->assertSame('partial', $curriculum->lock($this->lessons['a1'])['reason']);
        $this->assertFalse($curriculum->canAccess($this->lessons['a1']));
        // Première leçon du module ouvert : pas bloquée par le module A, jamais terminable.
        $this->assertTrue($curriculum->isUnlocked($this->lessons['b1']));
        $this->assertSame('sequential', $curriculum->lock($this->lessons['b2'])['reason']);
        $this->assertSame('Hors de votre accès', Curriculum::lockHint(['reason' => 'partial']));
    }

    public function test_scheduled_lesson_mails_follow_the_access_type(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 10)->setTime(7, 0));
        $partialOther = User::factory()->create();
        $complete = User::factory()->create();

        foreach ([[$this->learner, EnrollmentAccess::Progressif, null], [$partialOther, EnrollmentAccess::Partiel, [$this->moduleB->id]], [$complete, EnrollmentAccess::Complet, null]] as [$user, $access, $modules]) {
            Enrollment::create(['user_id' => $user->id, 'formation_id' => $this->course->id, 'enrolled_at' => '2027-01-03 10:00'])
                ->grantManually($access, $modules, null);
        }

        $this->artisan('formations:notify-unlocked-lessons')->assertSuccessful();

        Mail::assertSent(LessonsUnlockedMail::class, fn (LessonsUnlockedMail $mail) => $mail->hasTo($this->learner->email));
        Mail::assertNotSent(LessonsUnlockedMail::class, fn (LessonsUnlockedMail $mail) => $mail->hasTo($partialOther->email) || $mail->hasTo($complete->email));
        $this->assertSame(0, $complete->notifications()->count());
    }

    // ---------------------------------------------------------------- ajout manuel (admin)

    private function enrollmentsManager()
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        return Livewire::actingAs($this->admin)->test(EnrollmentsRelationManager::class, [
            'ownerRecord' => $this->course, 'pageClass' => EditFormation::class,
        ]);
    }

    public function test_the_admin_adds_a_brand_new_student_by_phone_with_a_partial_access(): void
    {
        $this->enrollmentsManager()
            ->callAction(TestAction::make('grantAccess')->table(), [
                'mode' => 'new', 'name' => 'Fatou Bamba', 'phone' => '+225 07 99 88 77 66',
                'access_type' => 'partiel', 'module_ids' => [$this->moduleB->id], 'expires_at' => null, 'notify' => true,
            ])
            ->assertHasNoActionErrors();

        $student = User::where('phone', '0799887766')->firstOrFail();
        $this->assertSame('apprenant', $student->role->value);

        $enrollment = $this->course->enrollments()->where('user_id', $student->id)->firstOrFail();
        $this->assertTrue($enrollment->isActive());
        $this->assertSame(EnrollmentAccess::Partiel, $enrollment->access_type);
        $this->assertSame([$this->moduleB->id], $enrollment->module_ids);
        $this->assertSame(1, $student->notifications()->where('type', FormationAccessGrantedNotification::class)->count());
        Mail::assertNothingSent();
    }

    public function test_the_admin_gives_an_existing_member_a_dated_access_and_the_access_mail_is_sent(): void
    {
        $this->enrollmentsManager()
            ->callAction(TestAction::make('grantAccess')->table(), [
                'mode' => 'existing', 'user_id' => $this->learner->id,
                'access_type' => 'complet', 'expires_at' => now()->addMonths(2)->toDateString(), 'notify' => true,
            ])
            ->assertHasNoActionErrors();

        $enrollment = $this->course->enrollments()->where('user_id', $this->learner->id)->firstOrFail();
        $this->assertSame(EnrollmentAccess::Complet, $enrollment->access_type);
        $this->assertSame(now()->addMonths(2)->toDateString(), $enrollment->expires_at->toDateString());
        Mail::assertSent(FormationAccessGrantedMail::class, fn (FormationAccessGrantedMail $mail) => $mail->hasTo($this->learner->email) && $mail->password === null);
    }

    public function test_access_can_be_edited_and_resent_with_a_new_password(): void
    {
        $enrollment = Enrollment::create(['user_id' => $this->learner->id, 'formation_id' => $this->course->id]);
        $enrollment->grantManually(EnrollmentAccess::Progressif, null, null);
        $oldHash = $this->learner->fresh()->password;

        $this->enrollmentsManager()
            ->callAction(TestAction::make('editAccess')->table($enrollment), [
                'access_type' => 'partiel', 'module_ids' => [$this->moduleA->id], 'expires_at' => null,
            ])
            ->assertHasNoActionErrors()
            ->callAction(TestAction::make('resendAccess')->table($enrollment), ['new_password' => true])
            ->assertHasNoActionErrors();

        $this->assertSame(EnrollmentAccess::Partiel, $enrollment->fresh()->access_type);
        $this->assertNotSame($oldHash, $this->learner->fresh()->password);
        Mail::assertSent(FormationAccessGrantedMail::class, fn (FormationAccessGrantedMail $mail) => $mail->password !== null);
    }

    // ---------------------------------------------------------------- publication

    public function test_an_empty_course_cannot_be_published(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $empty = Formation::create(['title' => 'Vide', 'category' => 'Culture', 'price' => 5000, 'status' => 'brouillon']);

        Livewire::actingAs($this->admin)->test(ListFormations::class)
            ->callAction(TestAction::make('togglePublish')->table($empty));
        $this->assertFalse($empty->fresh()->isPublished());

        Livewire::actingAs($this->admin)->test(EditFormation::class, ['record' => $empty->getRouteKey()])
            ->fillForm(['status' => 'publiee'])
            ->call('save')
            ->assertHasFormErrors(['status']);

        $module = $empty->modules()->create(['title' => 'Module', 'position' => 1]);
        Lesson::create(['formation_id' => $empty->id, 'formation_module_id' => $module->id, 'title' => 'Leçon', 'type' => 'video', 'position' => 1]);

        Livewire::actingAs($this->admin)->test(ListFormations::class)
            ->callAction(TestAction::make('togglePublish')->table($empty));
        $this->assertTrue($empty->fresh()->isPublished());
    }
}
