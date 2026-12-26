<?php

namespace App\Filament\Espace\Pages;

use App\Actions\DeclarePayment;
use App\Filament\Espace\Concerns\DeclaresManualPayment;
use App\Filament\Espace\Support\EspacePage;
use App\Models\Formation;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Paiement d'une formation premium (`/mon-espace/formations/{formation}/paiement`) :
 * paiement manuel déclaré, l'accès ne s'ouvre qu'après vérification par l'admin
 * (`FormationPolicy@follow`). Toute la règle anti-fraude reste dans `DeclarePayment`.
 */
class FormationCheckout extends EspacePage
{
    use AuthorizesRequests;
    use DeclaresManualPayment;

    protected static ?string $slug = 'formations/{formation}/paiement';

    protected static ?string $title = 'Paiement de la formation';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.espace.pages.checkout';

    public Formation $formation;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(Formation $formation): void
    {
        $user = Auth::user();

        // Déjà acheté / en vérification : on renvoie au bon endroit au lieu d'une page d'erreur.
        if (! $user->isAdmin() && $user->isEnrolledIn($formation)) {
            throw new HttpResponseException(redirect(CoursePlayer::getUrl(['formation' => $formation])));
        }

        if (! $user->isAdmin() && $user->hasPendingPaymentFor($formation)) {
            Notification::make()
                ->title('Paiement déjà déclaré')
                ->body('Votre paiement pour « '.$formation->title.' » est en cours de vérification. Votre accès s\'ouvrira dès qu\'il sera confirmé.')
                ->info()
                ->send();

            throw new HttpResponseException(redirect(Catalog::getUrl(['onglet' => 'mes-formations'])));
        }

        $this->authorize('enroll', $formation);

        if ($formation->isFree()) {
            throw new HttpResponseException(redirect(CoursePlayer::getUrl(['formation' => $formation])));
        }

        $this->formation = $formation;

        $this->form->fill([
            'method' => 'wave',
            'declared_amount' => (int) $formation->price,
        ]);
    }

    public function getTitle(): string
    {
        return 'Paiement — '.$this->formation->title;
    }

    public function getSubheading(): ?string
    {
        return 'Envoyez le montant par le moyen de votre choix, puis déclarez le paiement avec la capture du reçu. Votre accès s\'ouvre dès que l\'équipe l\'a vérifié.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Déclarer mon paiement')
                    ->schema($this->manualPaymentFields()),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        try {
            app(DeclarePayment::class)->handle(
                user: Auth::user(),
                payable: $this->formation,
                method: $data['method'],
                declaredAmount: (int) $data['declared_amount'],
                transactionId: filled($data['transaction_id'] ?? null) ? $data['transaction_id'] : null,
                proof: $data['proof'],
            );
        } catch (ValidationException $e) {
            Notification::make()->title($e->validator->errors()->first())->danger()->send();

            return;
        }

        Notification::make()
            ->title('Paiement déclaré')
            ->body('Vous recevez un suivi par e-mail. Votre accès s\'ouvre dès vérification.')
            ->success()
            ->send();

        $this->redirect(Dashboard::getUrl());
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $money = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
        $formation = $this->formation;

        return [
            'submitLabel' => 'J\'ai payé — envoyer la preuve',
            'submitIcon' => 'heroicon-m-paper-airplane',
            'cancelUrl' => Catalog::getUrl(['onglet' => 'explorer']),
            'summary' => [
                'title' => $formation->title,
                'subtitle' => $formation->subtitle ?: null,
                'image' => $formation->imageUrl(),
                'lines' => array_filter([
                    'Leçons' => (string) $formation->lessons()->count(),
                    'Durée' => $formation->duration_label ?: null,
                    'Prix' => $money($formation->price),
                ]),
                'total' => ['À payer', $money($formation->price)],
                'note' => 'Aucun débit automatique : votre inscription passe en « paiement à vérifier », puis accès à vie une fois le paiement confirmé.',
            ],
            'instructions' => [
                'method' => $this->data['method'] ?? 'wave',
                'amount' => (int) $formation->price,
                'itemLabel' => 'Formation — '.$formation->title,
            ],
        ];
    }
}
