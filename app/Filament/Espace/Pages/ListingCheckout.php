<?php

namespace App\Filament\Espace\Pages;

use App\Actions\PlaceListingOrder;
use App\Filament\Espace\Support\EspacePage;
use App\Models\MarketplaceListing;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Demande sur une annonce de producteur (`/mon-espace/marketplace/{listing}/commander`).
 * Le Roi du Manioc met en relation et historise — le règlement se fait directement avec le
 * producteur. Règles métier dans `PlaceListingOrder` (partagé avec l'ancien espace).
 */
class ListingCheckout extends EspacePage
{
    protected static ?string $slug = 'marketplace/{listing}/commander';

    protected static ?string $title = 'Commander une annonce';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.espace.pages.checkout';

    public MarketplaceListing $listing;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(MarketplaceListing $listing): void
    {
        abort_unless($listing->status->value === 'validee', 404);

        $this->listing = $listing;

        $this->form->fill([
            'contact_phone' => (string) Auth::user()->phone,
            'delivery_city' => (string) Auth::user()->city,
        ]);
    }

    public function getTitle(): string
    {
        return 'Commander — '.$this->listing->title;
    }

    public function getSubheading(): ?string
    {
        return 'Votre demande est transmise au producteur, qui vous recontacte. Le prix et la livraison se règlent directement avec lui.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Votre demande')
                    ->schema([
                        TextInput::make('quantity')
                            ->label('Quantité souhaitée')
                            ->placeholder('Ex : 500 kg, 10 sacs…')
                            ->required()
                            ->maxLength(80),
                        Textarea::make('message')
                            ->label('Message au producteur (facultatif)')
                            ->rows(3)
                            ->maxLength(500),
                    ]),
                Section::make('Livraison')
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2])->schema([
                            TextInput::make('contact_phone')
                                ->label('Téléphone')
                                ->tel()
                                ->required()
                                ->maxLength(40),
                            TextInput::make('delivery_city')
                                ->label('Ville')
                                ->required()
                                ->maxLength(120),
                        ]),
                        TextInput::make('delivery_address')
                            ->label('Adresse / point de repère')
                            ->required()
                            ->maxLength(255),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        try {
            $order = app(PlaceListingOrder::class)->handle(Auth::user(), $this->listing, $data['quantity'], [
                'contact_phone' => $data['contact_phone'],
                'delivery_address' => $data['delivery_address'],
                'delivery_city' => $data['delivery_city'],
                'customer_note' => filled($data['message'] ?? null) ? $data['message'] : null,
            ]);
        } catch (ValidationException $e) {
            Notification::make()->title($e->validator->errors()->first())->danger()->send();

            return;
        }

        Notification::make()
            ->title("Demande {$order->reference} envoyée")
            ->body('Le producteur va vous contacter.')
            ->success()
            ->send();

        $this->redirect(Orders::getUrl());
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $listing = $this->listing;

        return [
            'submitLabel' => 'Envoyer ma demande',
            'submitIcon' => 'heroicon-m-paper-airplane',
            'cancelUrl' => Marketplace::getUrl(),
            'summary' => [
                'title' => $listing->title,
                'subtitle' => $listing->seller_name ?: null,
                'lines' => array_filter([
                    'Type' => $listing->type ?: null,
                    'Lieu' => $listing->location ?: null,
                    'Prix' => $listing->price_label ?: 'À convenir',
                ]),
                'note' => 'Le Roi du Manioc ne touche pas l\'argent : vous réglez directement le producteur.',
            ],
            'whatsappUrl' => PlaceListingOrder::sellerWhatsapp($listing),
            'asideView' => 'filament.espace.pages.partials.listing-whatsapp',
        ];
    }
}
