<?php

namespace App\Filament\Espace\Pages;

use App\Actions\PlaceShopOrder;
use App\Filament\Espace\Concerns\DeclaresManualPayment;
use App\Filament\Espace\Support\EspacePage;
use App\Models\PaymentSetting;
use App\Models\ShopProduct;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Commande d'un produit de la boutique officielle (`/mon-espace/boutique/{product}/commander`) :
 * payer maintenant (preuve → vérification admin) ou à la livraison. Règles métier (stock,
 * paiement à la livraison refusé après 2 absences ou 3 commandes ouvertes, montants,
 * e-mails) dans `PlaceShopOrder` — partagé avec l'ancien espace.
 */
class ShopCheckout extends EspacePage
{
    use DeclaresManualPayment;

    protected static ?string $slug = 'boutique/{product}/commander';

    protected static ?string $title = 'Commander';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.espace.pages.checkout';

    public ShopProduct $product;

    /** Raison du refus du paiement à la livraison pour ce client (null = autorisé). */
    public ?string $codBlockedReason = null;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(ShopProduct $product): void
    {
        abort_unless($product->is_active, 404);

        $user = Auth::user();
        $this->product = $product;
        $this->codBlockedReason = PlaceShopOrder::cashOnDeliveryBlockedReason($user);

        $quantity = $this->clampQuantity((int) request('qty', 1));

        $this->form->fill([
            'quantity' => $quantity,
            'mode' => 'online',
            'contact_phone' => (string) $user->phone,
            'delivery_city' => (string) $user->city,
            'method' => 'wave',
            'declared_amount' => $this->total($quantity),
        ]);
    }

    public function getTitle(): string
    {
        return 'Commander — '.$this->product->name;
    }

    public function getSubheading(): ?string
    {
        return 'Choisissez de payer maintenant ou à la livraison, et indiquez où livrer.';
    }

    public function form(Schema $schema): Schema
    {
        $deliveryNote = PaymentSetting::current()->delivery_note;

        return $schema
            ->statePath('data')
            ->components([
                Section::make('Votre commande')
                    ->schema([
                        TextInput::make('quantity')
                            ->label('Quantité')
                            ->helperText('Stock disponible : '.$this->product->stock.'.')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(max(1, $this->product->stock))
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, $state): void {
                                $set('declared_amount', $this->total($this->clampQuantity((int) $state)));
                            }),
                        ToggleButtons::make('mode')
                            ->label('Comment souhaitez-vous payer ?')
                            ->options([
                                'online' => 'Payer maintenant',
                                'on_delivery' => 'Payer à la livraison',
                            ])
                            ->icons([
                                'online' => 'heroicon-m-device-phone-mobile',
                                'on_delivery' => 'heroicon-m-truck',
                            ])
                            ->disableOptionWhen(fn (string $value): bool => $value === 'on_delivery' && $this->codBlockedReason !== null)
                            ->in(fn (): array => $this->codBlockedReason === null ? ['online', 'on_delivery'] : ['online'])
                            ->helperText($this->codBlockedReason)
                            ->inline()
                            ->required()
                            ->live(),
                    ]),
                Section::make('Livraison')
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2])->schema([
                            TextInput::make('contact_phone')
                                ->label('Téléphone')
                                ->tel()
                                ->placeholder('07 00 00 00 00')
                                ->required()
                                ->maxLength(40),
                            TextInput::make('delivery_city')
                                ->label('Ville')
                                ->placeholder('Ex : Daloa')
                                ->required()
                                ->maxLength(120),
                        ]),
                        TextInput::make('delivery_address')
                            ->label('Adresse / point de repère')
                            ->placeholder('Quartier, rue, repère…')
                            ->required()
                            ->maxLength(255),
                        Textarea::make('customer_note')
                            ->label('Note (facultatif)')
                            ->placeholder('Précisions pour la livraison…')
                            ->rows(2)
                            ->maxLength(500),
                        Text::make($deliveryNote ?? '')
                            ->visible(filled($deliveryNote)),
                    ]),
                Section::make('Déclarer mon paiement')
                    ->visible(fn (Get $get): bool => $get('mode') === 'online')
                    ->schema($this->manualPaymentFields()),
                Section::make('Paiement à la livraison')
                    ->visible(fn (Get $get): bool => $get('mode') === 'on_delivery')
                    ->schema([
                        Text::make(fn (Get $get): string => 'Vous réglerez '.$this->money($this->total($this->clampQuantity((int) $get('quantity')))).' en espèces ou mobile money à la réception de votre commande. Notre équipe vous appelle pour convenir de la livraison.'),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $mode = $data['mode'];

        try {
            $order = app(PlaceShopOrder::class)->handle(
                user: Auth::user(),
                product: $this->product,
                quantity: (int) $data['quantity'],
                mode: $mode,
                delivery: [
                    'contact_phone' => $data['contact_phone'],
                    'delivery_address' => $data['delivery_address'],
                    'delivery_city' => $data['delivery_city'],
                    'customer_note' => filled($data['customer_note'] ?? null) ? $data['customer_note'] : null,
                ],
                payment: $mode === 'online' ? [
                    'method' => $data['method'],
                    'declared_amount' => (int) $data['declared_amount'],
                    'transaction_id' => filled($data['transaction_id'] ?? null) ? $data['transaction_id'] : null,
                    'proof' => $data['proof'],
                ] : null,
            );
        } catch (ValidationException $e) {
            Notification::make()->title($e->validator->errors()->first())->danger()->send();

            return;
        }

        Notification::make()
            ->title("Commande {$order->reference} enregistrée")
            ->body($mode === 'online' ? 'Elle sera préparée dès vérification de votre paiement.' : 'Vous réglez à la livraison.')
            ->success()
            ->send();

        $this->redirect(Orders::getUrl());
    }

    private function clampQuantity(int $quantity): int
    {
        return max(1, min($quantity, max(1, $this->product->stock)));
    }

    private function total(int $quantity): int
    {
        return (int) $this->product->price * $quantity + PlaceShopOrder::deliveryFee();
    }

    private function money(int $amount): string
    {
        return number_format($amount, 0, ',', ' ').' FCFA';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $quantity = $this->clampQuantity((int) ($this->data['quantity'] ?? 1));
        $fee = PlaceShopOrder::deliveryFee();
        $online = ($this->data['mode'] ?? 'online') === 'online';
        $label = $this->product->name.($quantity > 1 ? ' ×'.$quantity : '');

        return [
            'submitLabel' => $online ? 'J\'ai payé — envoyer la preuve' : 'Confirmer la commande',
            'submitIcon' => $online ? 'heroicon-m-paper-airplane' : 'heroicon-m-check',
            'cancelUrl' => Marketplace::getUrl(),
            'summary' => [
                'title' => 'Récapitulatif',
                'subtitle' => $this->product->name,
                'image' => $this->product->imageUrl(),
                'lines' => [
                    'Prix unitaire' => $this->money((int) $this->product->price),
                    'Quantité' => (string) $quantity,
                    'Sous-total' => $this->money((int) $this->product->price * $quantity),
                    'Livraison' => $fee ? $this->money($fee) : 'à convenir',
                ],
                'total' => [$online ? 'À payer' : 'À payer à la livraison', $this->money($this->total($quantity))],
            ],
            'instructions' => $online ? [
                'method' => $this->data['method'] ?? 'wave',
                'amount' => $this->total($quantity),
                'itemLabel' => $label,
            ] : null,
        ];
    }
}
