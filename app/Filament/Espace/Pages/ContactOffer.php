<?php

namespace App\Filament\Espace\Pages;

use App\Filament\Espace\Concerns\RequiresBuyerProfile;
use App\Filament\Espace\Concerns\StartsConnectionRequest;
use App\Filament\Espace\Support\EspacePage;
use App\Models\CropOffer;
use Illuminate\Support\Facades\Auth;

/**
 * L'acheteur contacte une offre producteur (`/mon-espace/acheteur/offres/{offer}/contacter`)
 * — amorce d'une mise en relation. Offre publiée uniquement (404 sinon), jamais sa propre
 * offre (403).
 */
class ContactOffer extends EspacePage
{
    use RequiresBuyerProfile;
    use StartsConnectionRequest;

    protected static ?string $slug = 'acheteur/offres/{offer}/contacter';

    protected static ?string $title = 'Demander un devis';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|array $routeMiddleware = ['throttle:10,1'];

    protected string $view = 'filament.espace.pages.start-request';

    public CropOffer $offer;

    public function mount(CropOffer $offer): void
    {
        abort_unless(CropOffer::published()->whereKey($offer->id)->exists(), 404);
        abort_if($offer->producerProfile->user_id === Auth::id(), 403, 'Vous ne pouvez pas contacter votre propre offre.');

        $this->offer = $offer;

        $this->form->fill([
            'quantity' => (float) $offer->quantity,
            'price_total' => $offer->price_indicative,
        ]);
    }

    public function getSubheading(): ?string
    {
        return 'La mise en relation se fait via la plateforme — vos coordonnées personnelles ne sont jamais partagées automatiquement.';
    }

    protected function requesterRole(): string
    {
        return 'acheteur';
    }

    protected function target(): CropOffer
    {
        return $this->offer;
    }

    protected function sentNotificationTitle(): string
    {
        return 'Demande envoyée.';
    }

    protected function unitLabel(): string
    {
        return $this->offer->unit->label();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $offer = $this->offer->loadMissing('producerProfile');
        $qty = rtrim(rtrim(number_format((float) $offer->quantity, 2, ',', ' '), '0'), ',');

        return [
            'submitLabel' => 'Envoyer la demande',
            'summary' => [
                'title' => $offer->product_name,
                'subtitle' => $offer->producerProfile->business_name.' · '.$offer->location,
                'facts' => array_filter([
                    'Disponible' => $qty.' '.$offer->unit->label(),
                    'Prix indicatif' => $offer->price_indicative ? number_format($offer->price_indicative, 0, ',', ' ').' FCFA / '.$offer->unit->label() : 'À convenir',
                    'Qualité' => $offer->quality_grade,
                    'Producteur vérifié' => $offer->producerProfile->isVerified() ? 'Oui' : 'Pas encore',
                ]),
            ],
        ];
    }
}
