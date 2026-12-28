<?php

namespace App\Filament\Espace\Pages;

use App\Filament\Espace\Concerns\RequiresProducerProfile;
use App\Filament\Espace\Concerns\StartsConnectionRequest;
use App\Filament\Espace\Support\EspacePage;
use App\Models\BuyerNeed;
use Illuminate\Support\Facades\Auth;

/**
 * Le producteur répond à un besoin acheteur (`/mon-espace/producteur/besoins/{need}/repondre`)
 * — amorce d'une mise en relation. Besoin ouvert uniquement (404 sinon), jamais son propre
 * besoin (403).
 */
class RespondToNeed extends EspacePage
{
    use RequiresProducerProfile;
    use StartsConnectionRequest;

    protected static ?string $slug = 'producteur/besoins/{need}/repondre';

    protected static ?string $title = 'Répondre au besoin';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|array $routeMiddleware = ['throttle:10,1'];

    protected string $view = 'filament.espace.pages.start-request';

    public BuyerNeed $need;

    public function mount(BuyerNeed $need): void
    {
        abort_unless(BuyerNeed::open()->whereKey($need->id)->exists(), 404);
        abort_if($need->buyerProfile->user_id === Auth::id(), 403, 'Vous ne pouvez pas répondre à votre propre besoin.');

        $this->need = $need;

        $this->form->fill([
            'quantity' => (float) $need->quantity,
            'price_total' => $need->budget_indicative,
        ]);
    }

    public function getSubheading(): ?string
    {
        return 'Proposez votre offre à cet acheteur — la discussion se poursuit ensuite sur la plateforme.';
    }

    protected function requesterRole(): string
    {
        return 'producteur';
    }

    protected function target(): BuyerNeed
    {
        return $this->need;
    }

    protected function sentNotificationTitle(): string
    {
        return 'Réponse envoyée.';
    }

    protected function unitLabel(): string
    {
        return $this->need->unit->label();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $need = $this->need->loadMissing('buyerProfile');
        $qty = rtrim(rtrim(number_format((float) $need->quantity, 2, ',', ' '), '0'), ',');

        return [
            'submitLabel' => 'Envoyer ma proposition',
            'summary' => [
                'title' => $need->product_wanted,
                'subtitle' => ($need->buyerProfile->company_name ?: 'Acheteur').' · '.$need->location,
                'facts' => array_filter([
                    'Quantité recherchée' => $qty.' '.$need->unit->label(),
                    'Fréquence' => $need->frequency === 'recurrent' ? 'Récurrent' : 'Ponctuel',
                    'Pour le' => $need->wanted_date?->format('d/m/Y'),
                    'Budget indicatif' => $need->budget_indicative ? number_format($need->budget_indicative, 0, ',', ' ').' FCFA' : 'À convenir',
                    'Qualité attendue' => $need->quality_desc,
                ]),
            ],
        ];
    }
}
