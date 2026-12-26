<?php

namespace App\Filament\Espace\Resources\BuyerNeeds\Pages;

use App\Filament\Espace\Concerns\RequiresBuyerProfile;
use App\Filament\Espace\Resources\BuyerNeeds\BuyerNeedResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Comparaison des devis reçus pour un besoin (§7) : pour chaque producteur qui a répondu,
 * son dernier chiffrage connu — la dernière carte de proposition du fil si la négociation
 * a avancé, sinon le chiffrage saisi au premier contact. Jamais un chiffre recalculé.
 */
class NeedQuotes extends Page
{
    use InteractsWithRecord;
    use RequiresBuyerProfile;

    protected static string $resource = BuyerNeedResource::class;

    protected string $view = 'filament.espace.pages.need-quotes';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        $this->authorize('view', $this->record);
    }

    public function getTitle(): string|Htmlable
    {
        return 'Devis reçus — '.$this->record->product_wanted;
    }

    public function getSubheading(): ?string
    {
        return 'Comparez les propositions des producteurs qui ont répondu, puis ouvrez un fil pour négocier ou conclure.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit')
                ->label('Modifier le besoin')
                ->icon('heroicon-m-pencil-square')
                ->color('gray')
                ->url(fn (): string => BuyerNeedResource::getUrl('edit', ['record' => $this->record])),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'quotes' => $this->record->connectionRequests()
                ->with('producerProfile')
                ->latest()
                ->get()
                ->map(function ($request) {
                    $terms = $request->latestProposal()?->proposal_terms ?? $request->initial_proposal_terms ?? [];

                    return [
                        'request' => $request,
                        'quantity' => $terms['quantity'] ?? null,
                        'unit' => $terms['unit'] ?? null,
                        'priceTotal' => $terms['price_total'] ?? null,
                    ];
                }),
        ];
    }
}
