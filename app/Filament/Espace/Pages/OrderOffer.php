<?php

namespace App\Filament\Espace\Pages;

use App\Actions\CreateCropOrder;
use App\Enums\CropUnit;
use App\Filament\Espace\Concerns\RequiresBuyerProfile;
use App\Filament\Espace\Support\EspacePage;
use App\Livewire\Buyer\CropOrderForm;
use App\Models\CropOffer;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Commande structurée d'une offre producteur (`/mon-espace/acheteur/offres/{offer}/commander`,
 * §1/§2) — distincte de la mise en relation par chat : la commande n'est jamais acceptée
 * automatiquement, le producteur répond puis chiffre. Règles métier dans `CreateCropOrder`.
 */
class OrderOffer extends EspacePage
{
    use RequiresBuyerProfile;

    protected static ?string $slug = 'acheteur/offres/{offer}/commander';

    protected static ?string $title = 'Passer une commande';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|array $routeMiddleware = ['throttle:10,1'];

    protected string $view = 'filament.espace.pages.start-request';

    public CropOffer $offer;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(CropOffer $offer): void
    {
        abort_unless(CropOffer::published()->whereKey($offer->id)->exists(), 404);
        abort_if($offer->producerProfile->user_id === Auth::id(), 403, 'Vous ne pouvez pas commander votre propre offre.');

        $this->offer = $offer;

        $this->form->fill([
            'quantity' => (float) $offer->quantity,
            'unit' => $offer->unit->value,
            'delivery_location' => $offer->location,
        ]);
    }

    public function getSubheading(): ?string
    {
        return 'Le producteur accepte ou refuse votre commande, puis vous envoie son prix (livraison comprise). Rien n\'est engagé avant votre accord sur ce prix.';
    }

    public function form(Schema $schema): Schema
    {
        $methods = array_combine(CropOrderForm::PAYMENT_METHODS, CropOrderForm::PAYMENT_METHODS);

        return $schema
            ->statePath('data')
            ->components([
                Section::make('Votre commande')
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2])->schema([
                            TextInput::make('quantity')
                                ->label('Quantité')
                                ->numeric()
                                ->minValue(0.01)
                                ->maxValue(99999999.99)
                                ->required(),
                            Select::make('unit')
                                ->label('Unité')
                                ->options(CropUnit::class)
                                ->required()
                                ->native(false),
                        ]),
                        TextInput::make('quality_expected')
                            ->label('Qualité attendue (facultatif)')
                            ->maxLength(255),
                    ]),
                Section::make('Livraison et paiement')
                    ->schema([
                        TextInput::make('delivery_location')
                            ->label('Lieu de livraison')
                            ->required()
                            ->maxLength(255),
                        DatePicker::make('desired_date')
                            ->label('Date souhaitée (facultatif)')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->minDate(today()),
                        Textarea::make('delivery_notes')
                            ->label('Précisions sur la livraison (facultatif)')
                            ->rows(3)
                            ->maxLength(1000),
                        Select::make('payment_method')
                            ->label('Moyen de paiement envisagé')
                            ->helperText('Le règlement se fait directement avec le producteur — Le Roi du Manioc ne touche pas l\'argent.')
                            ->options($methods)
                            ->required()
                            ->live()
                            ->native(false),
                        TextInput::make('payment_method_other')
                            ->label('Précisez le moyen de paiement')
                            ->maxLength(100)
                            ->required(fn (Get $get): bool => $get('payment_method') === 'Autre')
                            ->visible(fn (Get $get): bool => $get('payment_method') === 'Autre'),
                        Textarea::make('buyer_message')
                            ->label('Message au producteur (facultatif)')
                            ->rows(3)
                            ->maxLength(1000),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $paymentMethod = $data['payment_method'];
        if ($paymentMethod === 'Autre') {
            $paymentMethod = filled($data['payment_method_other'] ?? null) ? $data['payment_method_other'] : 'Autre';
        }

        $unit = $data['unit'] instanceof CropUnit ? $data['unit']->value : $data['unit'];

        try {
            $cropOrder = app(CreateCropOrder::class)->handle(
                Auth::user(),
                $this->offer,
                (float) $data['quantity'],
                $unit,
                $data['delivery_location'],
                filled($data['desired_date'] ?? null) ? new \DateTimeImmutable($data['desired_date']) : null,
                filled($data['delivery_notes'] ?? null) ? $data['delivery_notes'] : null,
                $paymentMethod,
                filled($data['quality_expected'] ?? null) ? $data['quality_expected'] : null,
                filled($data['buyer_message'] ?? null) ? $data['buyer_message'] : null,
            );
        } catch (ValidationException $e) {
            Notification::make()->title($e->validator->errors()->first())->danger()->send();

            return;
        }

        Notification::make()->title('Commande envoyée au producteur.')->success()->send();

        $this->redirect(CropOrderDetail::getUrl(['cropOrder' => $cropOrder]));
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $offer = $this->offer->loadMissing(['producerProfile', 'priceTiers']);
        $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ',');

        $facts = [
            'Disponible' => $qty($offer->quantity).' '.$offer->unit->label(),
            'Prix indicatif' => $offer->price_indicative ? number_format($offer->price_indicative, 0, ',', ' ').' FCFA / '.$offer->unit->label() : 'À convenir',
            'Commande minimale' => $offer->min_order_quantity ? $qty($offer->min_order_quantity).' '.$offer->unit->label() : null,
            'Qualité' => $offer->quality_grade,
        ];

        foreach ($offer->priceTiers as $tier) {
            $facts['Dès '.$qty($tier->min_quantity).' '.$offer->unit->label()] = number_format($tier->price, 0, ',', ' ').' FCFA / '.$offer->unit->label();
        }

        return [
            'submitLabel' => 'Envoyer la commande',
            'summary' => [
                'title' => $offer->product_name,
                'subtitle' => $offer->producerProfile->business_name.' · '.$offer->location,
                'facts' => array_filter($facts),
            ],
        ];
    }
}
