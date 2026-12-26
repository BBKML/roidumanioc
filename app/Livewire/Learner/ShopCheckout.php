<?php

namespace App\Livewire\Learner;

use App\Actions\PlaceShopOrder;
use App\Enums\PaymentMethod;
use App\Models\PaymentSetting;
use App\Models\ShopProduct;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.learner')]
class ShopCheckout extends Component
{
    use WithFileUploads;

    public ShopProduct $product;

    public int $quantity = 1;

    /** online | on_delivery */
    public string $mode = 'online';

    /** Le client a-t-il le droit de payer à la livraison ? */
    public bool $codAllowed = true;

    public ?string $codBlockedReason = null;

    // Livraison (toujours demandée — produit physique)
    public string $contactPhone = '';

    public string $deliveryAddress = '';

    public string $deliveryCity = '';

    public ?string $customerNote = null;

    // Paiement en ligne
    public string $method = 'wave';

    public ?int $declaredAmount = null;

    public ?string $transactionId = null;

    public $proof;

    public function mount(ShopProduct $product): void
    {
        abort_unless($product->is_active, 404);

        $user = auth()->user();
        $this->product = $product;
        $this->quantity = max(1, min((int) request('qty', 1), max(1, $product->stock)));
        $this->contactPhone = (string) $user->phone;
        $this->deliveryCity = (string) $user->city;
        $this->declaredAmount = $this->total();

        $this->codBlockedReason = PlaceShopOrder::cashOnDeliveryBlockedReason($user);
        $this->codAllowed = $this->codBlockedReason === null;

        if (! $this->codAllowed) {
            $this->mode = 'online';
        }
    }

    public function setQty(int $qty): void
    {
        $this->quantity = max(1, min($qty, max(1, $this->product->stock)));
        $this->declaredAmount = $this->total();
    }

    public function updatedMode(): void
    {
        $this->declaredAmount = $this->total();
        $this->resetValidation();
    }

    public function deliveryFee(): int
    {
        return PlaceShopOrder::deliveryFee();
    }

    public function subtotal(): int
    {
        return (int) $this->product->price * max(1, $this->quantity);
    }

    public function total(): int
    {
        return $this->subtotal() + $this->deliveryFee();
    }

    protected function rules(): array
    {
        $rules = [
            'quantity' => ['required', 'integer', 'min:1', 'max:'.max(1, $this->product->stock)],
            'mode' => ['required', 'in:online,on_delivery'],
            'contactPhone' => ['required', 'string', 'max:40'],
            'deliveryAddress' => ['required', 'string', 'max:255'],
            'deliveryCity' => ['required', 'string', 'max:120'],
            'customerNote' => ['nullable', 'string', 'max:500'],
        ];

        if ($this->mode === 'online') {
            $rules['method'] = ['required', 'in:'.collect(PaymentMethod::cases())->map->value->implode(',')];
            $rules['declaredAmount'] = ['required', 'integer', 'min:1'];
            $rules['transactionId'] = ['nullable', 'string', 'max:60'];
            $rules['proof'] = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
        }

        return $rules;
    }

    public function placeOrder(PlaceShopOrder $placeOrder)
    {
        $this->validate();

        abort_if($this->mode === 'on_delivery' && ! $this->codAllowed, 403, 'Paiement à la livraison indisponible.');

        $order = $placeOrder->handle(
            user: auth()->user(),
            product: $this->product,
            quantity: $this->quantity,
            mode: $this->mode,
            delivery: [
                'contact_phone' => $this->contactPhone,
                'delivery_address' => $this->deliveryAddress,
                'delivery_city' => $this->deliveryCity,
                'customer_note' => $this->customerNote,
            ],
            payment: $this->mode === 'online' ? [
                'method' => $this->method,
                'declared_amount' => (int) $this->declaredAmount,
                'transaction_id' => $this->transactionId,
                'proof' => $this->proof,
            ] : null,
        );

        session()->flash('flash', $this->mode === 'online'
            ? "Commande {$order->reference} enregistrée. Accès dès vérification du paiement."
            : "Commande {$order->reference} enregistrée. Vous réglez à la livraison.");

        return $this->redirectRoute('learner.orders', navigate: true);
    }

    public function render()
    {
        $settings = PaymentSetting::current();

        return view('livewire.learner.shop-checkout', [
            'settings' => $settings,
            'methods' => PaymentMethod::cases(),
            'whatsapp' => Str::of($settings->whatsapp ?? '')->replaceMatches('/\D+/', ''),
        ]);
    }
}
