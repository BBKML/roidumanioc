<?php

namespace Database\Seeders;

use App\Actions\AcceptConnectionRequest;
use App\Actions\CreateConnectionRequest;
use App\Actions\SendConnectionProposal;
use App\Actions\SendConversationMessage;
use App\Actions\SubmitReview;
use App\Enums\ReviewDirection;
use App\Http\Controllers\RegistrationFormController;
use App\Models\BuyerNeed;
use App\Models\BuyerProfile;
use App\Models\Certificate;
use App\Models\CropOffer;
use App\Models\Enrollment;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\Lesson;
use App\Models\LessonComment;
use App\Models\LessonProgress;
use App\Models\Payment;
use App\Models\RegistrationForm;
use App\Models\RegistrationLead;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Données des captures d'écran des guides d'utilisation (docs/guides) — JAMAIS sur la base
 * de travail ni en production : refuse de tourner si la base ne s'appelle pas « …guide… »
 * ou si l'application n'est pas en local. À lancer après `db:seed` sur une base vierge :
 *
 *   DB_DATABASE=roi_manioc_guide php artisan db:seed --class=GuideDemoSeeder
 *
 * Identités : uniquement des personnes fictives en @exemple.ci (le compte admin de démo est
 * renommé « Équipe Le Roi du Manioc »). Aucun e-mail n'est envoyé (mailer « array »).
 */
class GuideDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') || ! str_contains(DB::connection()->getDatabaseName(), 'guide')) {
            $this->command?->error('Réservé à la base des guides (APP_ENV=local, DB_DATABASE contenant « guide »).');

            return;
        }

        config(['mail.default' => 'array', 'queue.default' => 'sync']);

        $this->neutralizeIdentities();
        $this->enrichFormations();
        $this->paymentsWithProof();
        $needs = $this->buyerNeeds();
        $this->connections($needs);
        $this->campaign();

        $this->command?->info('Données des guides prêtes.');
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    /** Admin de démo neutre + toutes les adresses en @exemple.ci. */
    private function neutralizeIdentities(): void
    {
        $admin = User::where('role', 'admin')->orderBy('id')->firstOrFail();
        $admin->forceFill([
            'name' => 'Équipe Le Roi du Manioc',
            'email' => 'admin@exemple.ci',
            'phone' => '0700000001',
            'city' => 'Yamoussoukro',
            'password' => Hash::make('guide'),
        ])->save();

        foreach (User::where('email', 'not like', '%@exemple.ci')->get() as $user) {
            $user->forceFill(['email' => Str::slug($user->name, '.').'@exemple.ci'])->save();
        }

        // Numéros d'exemple : sans eux, le bouton WhatsApp n'apparaît pas une fois l'accord conclu.
        foreach (User::whereNull('phone')->orderBy('id')->get() as $user) {
            $user->forceFill(['phone' => '07000001'.str_pad((string) $user->id, 2, '0', STR_PAD_LEFT)])->save();
        }
    }

    private function enrichFormations(): void
    {
        $aicha = $this->user('aicha@exemple.ci');
        $admin = $this->user('admin@exemple.ci');

        $f1 = Formation::where('slug', 'reussir-la-culture-du-manioc')->firstOrFail();
        $f5 = Formation::where('slug', 'les-bases-de-la-culture-du-manioc')->firstOrFail();
        $f2 = Formation::where('slug', 'fertilisation-et-rendement')->firstOrFail();

        $f1->forceFill(['certificate_enabled' => true])->save();
        $f5->forceFill(['certificate_enabled' => true])->save();

        $first = $f1->modules()->orderBy('position')->first();
        $first?->update(['title' => 'Module 1 — Préparer et planter']);
        $f1->lessons()->update(['comments_enabled' => true]);
        foreach ([$f1, $f5] as $formation) {
            $formation->lessons()->where('type', 'video')->update([
                'video_provider' => 'none', 'video_url' => null,
                'content' => '<p>Dans cette leçon, vous apprenez les bons gestes, étape par étape.</p><ul><li>Choisissez des boutures saines de 20 à 25 cm.</li><li>Plantez en ligne, à 1 m d\'écart.</li><li>Désherbez dès la troisième semaine.</li></ul>',
            ]);
        }

        $module2 = FormationModule::firstOrCreate(
            ['formation_id' => $f1->id, 'title' => 'Module 2 — Récolter et vendre'],
            ['position' => 2, 'is_active' => true],
        );

        Lesson::firstOrCreate(['formation_module_id' => $module2->id, 'title' => 'Récolter au bon moment'], [
            'formation_id' => $f1->id, 'type' => 'video', 'video_provider' => 'none', 'position' => 1,
            'duration_label' => '12 min', 'is_active' => true, 'comments_enabled' => true,
            'content' => '<p>Repérez les signes de maturité : feuilles du bas qui jaunissent, tubercules bien formés (9 à 12 mois selon la variété).</p>',
        ]);
        Lesson::firstOrCreate(['formation_module_id' => $module2->id, 'title' => 'Quiz — Bilan du module'], [
            'formation_id' => $f1->id, 'type' => 'quiz', 'video_provider' => 'none', 'position' => 2,
            'is_active' => true, 'quiz_pass_percent' => 70,
            'quiz_questions' => [
                ['question' => 'À partir de quel âge récolte-t-on en général le manioc ?', 'explanation' => 'Entre 9 et 12 mois selon la variété.',
                    'options' => [['text' => '3 mois', 'is_correct' => false], ['text' => '9 à 12 mois', 'is_correct' => true], ['text' => '3 ans', 'is_correct' => false]]],
                ['question' => 'Combien de temps se conservent les tubercules frais après récolte ?', 'explanation' => 'Environ 48 heures : il faut les transformer ou les vendre vite.',
                    'options' => [['text' => 'Environ 48 heures', 'is_correct' => true], ['text' => 'Un mois', 'is_correct' => false]]],
            ],
        ]);
        Lesson::firstOrCreate(['formation_module_id' => $module2->id, 'title' => 'Vendre sa récolte au meilleur prix'], [
            'formation_id' => $f1->id, 'type' => 'video', 'video_provider' => 'none', 'position' => 3,
            'duration_label' => '15 min', 'is_active' => true, 'drip_days' => 60,
            'content' => '<p>Trouver ses acheteurs, négocier, organiser la livraison.</p>',
        ]);

        // Aïcha a terminé la formation gratuite → certificat.
        foreach ($f5->lessons()->get() as $lesson) {
            LessonProgress::updateOrCreate(['user_id' => $aicha->id, 'lesson_id' => $lesson->id], ['completed_at' => now()->subDays(3)]);
        }
        Certificate::issueIfEligible($aicha, $f5);

        // Une question d'Aïcha et la réponse de l'équipe.
        $lesson = $f1->lessons()->orderBy('position')->skip(1)->first() ?? $f1->lessons()->first();
        $question = LessonComment::firstOrCreate(
            ['lesson_id' => $lesson->id, 'user_id' => $aicha->id, 'parent_id' => null],
            ['body' => 'Bonjour, quelle distance faut-il laisser entre deux boutures sur un sol argileux ?'],
        );
        LessonComment::firstOrCreate(
            ['lesson_id' => $lesson->id, 'user_id' => $admin->id, 'parent_id' => $question->id],
            ['body' => 'Bonjour Aïcha, comptez 1 m entre les lignes et 0,80 m entre les boutures sur ce type de sol.'],
        );

        // Aïcha attend la validation de son paiement pour une 2e formation.
        $enrollment = Enrollment::updateOrCreate(['user_id' => $aicha->id, 'formation_id' => $f2->id], ['status' => 'paiement']);
        $payment = Payment::updateOrCreate(['reference' => 'RDM-8803'], [
            'user_id' => $aicha->id, 'payable_type' => Formation::class, 'payable_id' => $f2->id,
            'enrollment_id' => $enrollment->id, 'submitted_at' => now()->subHour(), 'label' => 'Formation — '.$f2->title,
            'amount' => $f2->price, 'quantity' => 1, 'method' => 'orange_money', 'status' => 'a_verifier',
            'declared_amount' => $f2->price, 'transaction_id' => 'OM58830012',
        ]);
        $this->attachProof($payment, 'Orange Money', $f2->price);
    }

    private function paymentsWithProof(): void
    {
        foreach (Payment::where('status', 'a_verifier')->whereNull('proof_path')->get() as $payment) {
            $this->attachProof($payment, $payment->method->label(), (int) $payment->declared_amount);
        }
    }

    /** Capture d'exemple (marquée EXEMPLE) sur le disque privé, comme une vraie preuve. */
    private function attachProof(Payment $payment, string $operator, int $amount): void
    {
        $img = imagecreatetruecolor(540, 820);
        $white = imagecolorallocate($img, 255, 255, 255);
        $ink = imagecolorallocate($img, 30, 41, 34);
        $muted = imagecolorallocate($img, 110, 120, 112);
        $green = imagecolorallocate($img, 47, 122, 65);
        $stamp = imagecolorallocate($img, 200, 60, 60);
        imagefill($img, 0, 0, $white);
        imagefilledrectangle($img, 0, 0, 540, 120, $green);
        imagestring($img, 5, 30, 50, $operator.' - Paiement envoye', $white);
        imagestring($img, 5, 30, 190, number_format($amount, 0, ',', ' ').' FCFA', $ink);
        imagestring($img, 3, 30, 240, 'Vers : Le Roi du Manioc', $muted);
        imagestring($img, 3, 30, 270, 'Ref. transaction : '.$payment->transaction_id, $muted);
        imagestring($img, 3, 30, 300, 'Date : '.now()->subDay()->format('d/m/Y H:i'), $muted);
        imagestring($img, 5, 170, 560, 'CAPTURE D EXEMPLE', $stamp);
        imagestring($img, 3, 150, 590, '(donnees fictives - guide)', $stamp);
        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);

        $path = 'proofs/guide/'.Str::lower($payment->reference).'.png';
        Storage::disk('local')->put($path, $png);

        $payment->forceFill(['proof_path' => $path, 'proof_mime' => 'image/png', 'proof_hash' => hash('sha256', $png)]);
        $payment->runAutoCheck();
        $payment->save();
    }

    /** @return array<string, BuyerNeed> */
    private function buyerNeeds(): array
    {
        $profile = fn (string $email): BuyerProfile => $this->user($email)->buyerProfile;
        $desire = $profile('desire.kouame@exemple.ci');

        return [
            'farine' => BuyerNeed::updateOrCreate(['buyer_profile_id' => $desire->id, 'product_wanted' => 'Manioc frais pour farine panifiable'], [
                'quantity' => 20, 'unit' => 'tonne', 'location' => 'Abidjan — Yopougon', 'wanted_date' => now()->addWeeks(5)->toDateString(),
                'frequency' => 'recurrent', 'quality_desc' => 'Tubercules de moins de 48 h, sans pourriture', 'budget_indicative' => 4800000,
                'description' => 'Livraison mensuelle souhaitée pour notre minoterie.', 'status' => 'ouvert',
            ]),
            'cossettes' => BuyerNeed::updateOrCreate(['buyer_profile_id' => $profile('ibrahim.kouame@exemple.ci')->id, 'product_wanted' => 'Cossettes séchées'], [
                'quantity' => 10, 'unit' => 'tonne', 'location' => 'Abidjan — Port', 'wanted_date' => now()->addWeeks(3)->toDateString(),
                'frequency' => 'ponctuel', 'budget_indicative' => 2500000, 'status' => 'ouvert',
            ]),
            'amidon' => BuyerNeed::updateOrCreate(['buyer_profile_id' => $profile('christelle.ahoua@exemple.ci')->id, 'product_wanted' => 'Amidon natif de manioc'], [
                'quantity' => 5, 'unit' => 'tonne', 'location' => 'Abidjan — Zone 4', 'wanted_date' => now()->addWeeks(6)->toDateString(),
                'frequency' => 'recurrent', 'status' => 'ouvert',
            ]),
        ];
    }

    /** @param  array<string, BuyerNeed>  $needs */
    private function connections(array $needs): void
    {
        $create = app(CreateConnectionRequest::class);
        $say = app(SendConversationMessage::class);

        $sekou = $this->user('sekou.bakayoko@exemple.ci');
        $aya = $this->user('aya.kouassi@exemple.ci');
        $issa = $this->user('issa.coulibaly@exemple.ci');
        $desire = $this->user('desire.kouame@exemple.ci');
        $ibrahim = $this->user('ibrahim.kouame@exemple.ci');
        $christelle = $this->user('christelle.ahoua@exemple.ci');

        $offer = fn (User $producer, string $like): CropOffer => CropOffer::where('producer_profile_id', $producer->producerProfile->id)
            ->where('product_name', 'like', $like)->firstOrFail();

        // 1) Nouvelle demande, en attente de réponse du producteur.
        $create->handle($desire, 'acheteur', $offer($sekou, 'Cossettes%'),
            'Bonjour, je cherche 8 tonnes de cossettes pour notre minoterie à Yopougon. Livraison possible fin du mois ?', 8, 1600000);
        RateLimiter::clear('connection-request:'.$desire->id);

        // 2) En discussion.
        $chat = $create->handle($ibrahim, 'acheteur', $offer($sekou, 'Boutures Saines%'),
            'Bonjour, avez-vous 20 000 boutures disponibles pour une plantation de 2 hectares ?');
        $chat->accept($sekou);
        $chat->moveToNegotiation($sekou);
        $say->handle($sekou, $chat, 'Bonjour, oui nous avons 20 000 boutures saines, coupées sur des plants de 10 mois.', notify: false);
        $say->handle($ibrahim, $chat, 'Parfait. Pouvez-vous livrer à Bouaké ?', notify: false);
        $say->handle($sekou, $chat, 'Oui, nous livrons à Bouaké le mardi. Je vous fais une proposition dès que vous confirmez la date.');

        // 3) Proposition à valider par l'acheteur.
        $deal = $create->handle($desire, 'acheteur', $offer($sekou, 'Manioc Frais d%'),
            'Bonjour, votre manioc frais m\'intéresse pour notre production de farine.');
        RateLimiter::clear('connection-request:'.$desire->id);
        $deal->accept($sekou);
        $deal->moveToNegotiation($sekou);
        $say->handle($sekou, $deal, 'Bonjour, quelle quantité vous faut-il et pour quand ?', notify: false);
        $say->handle($desire, $deal, '5 tonnes, livrées à Yopougon d\'ici 10 jours.', notify: false);
        app(SendConnectionProposal::class)->handle($sekou, $deal->fresh(), 5, 'tonne', 1250000, 'Livraison comprise, sous 10 jours.');

        // 4) Accord conclu (paiement et livraison à régler entre eux).
        $agreed = $create->handle($christelle, 'acheteur', $offer($sekou, 'Farine Panifiable%'),
            'Bonjour, nous voulons tester votre farine HQCF pour notre brasserie.', 2, 1300000);
        app(AcceptConnectionRequest::class)->handle($sekou, $agreed);
        $say->handle($sekou, $agreed->fresh(), 'Merci pour votre confiance ! Je vous appelle demain pour la livraison.', notify: false);

        // 5) Affaire terminée : l'acheteur a confirmé la réception, avis à donner.
        $done = $create->handle($desire, 'acheteur', $offer($aya, 'Attiéké%'),
            'Bonjour, 500 kg d\'attiéké sous vide pour un salon professionnel.', 500, 750000);
        RateLimiter::clear('connection-request:'.$desire->id);
        app(AcceptConnectionRequest::class)->handle($aya, $done);
        $collaboration = $done->fresh()->collaboration;
        $collaboration?->markReceived($desire);
        if ($collaboration) {
            app(SubmitReview::class)->handle($aya, $collaboration->fresh(), 5,
                collect(ReviewDirection::ProducteurVersAcheteur->criteria())->mapWithKeys(fn ($label, $key) => [$key => 5])->all(),
                'Acheteur sérieux, paiement rapide.');
        }

        $desire->favoriteProducers()->syncWithoutDetaching([$sekou->producerProfile->id, $aya->producerProfile->id]);

        // 6) Deux producteurs répondent au même besoin → devis à comparer.
        $create->handle($sekou, 'producteur', $needs['farine'],
            'Bonjour, nous pouvons livrer 20 tonnes par mois à Yopougon.', 20, 4600000);
        $create->handle($issa, 'producteur', $needs['farine'],
            'Bonjour, 20 tonnes disponibles dès la semaine prochaine.', 20, 4400000);
    }

    private function campaign(): void
    {
        $form = RegistrationForm::updateOrCreate(['slug' => 'formation-intensive-mars'], [
            'title' => 'Formation intensive — Session de mars',
            'status' => 'publiee',
            'subtitle' => '3 jours de pratique au champ à Yamoussoukro',
            'whatsapp_number' => '0700000001',
            'intro' => 'Apprenez à **réussir votre plantation** de A à Z avec nos formateurs.',
            'objectives' => "Choisir des boutures saines\nPréparer le sol\nPlanter et entretenir",
            'schedule_info' => "Du 10 au 12 mars\nDe 8 h à 16 h",
            'program' => "## Jour 1\nLe sol et les boutures\n## Jour 2\nPlantation au champ\n## Jour 3\nEntretien et récolte",
            'price_amount' => '75 000 FCFA',
            'payment_methods' => "Wave\nOrange Money\nMTN Mobile Money",
            'early_bird_deadline' => now()->addDays(12)->setTime(23, 59),
            'deposit_amount' => '25 000 FCFA',
            'deposit_note' => 'Le solde est à régler le premier jour.',
        ]);

        $leads = [
            ['Femme', 'Traoré', 'Mariam', 'mariam.traore@exemple.ci', '0707070701', 'nouveau'],
            ['Homme', 'Kouadio', 'Jean', null, '0505050502', 'contacte'],
            ['Homme', 'Bamba', 'Ali', 'ali.bamba@exemple.ci', '0101010103', 'inscrit'],
        ];
        foreach ($leads as [$gender, $last, $first, $email, $phone, $status]) {
            RegistrationLead::updateOrCreate(['registration_form_id' => $form->id, 'phone_1' => $phone], [
                'gender' => $gender, 'last_name' => $last, 'first_name' => $first, 'email' => $email,
                'whatsapp' => $phone, 'experience_level' => RegistrationFormController::EXPERIENCE_LEVELS[0],
                'age_range' => RegistrationFormController::AGE_RANGES[1], 'profession' => 'Agriculteur',
                'city_country' => 'Yamoussoukro, Côte d\'Ivoire', 'payment_method' => 'Wave', 'status' => $status,
            ]);
        }
    }
}
