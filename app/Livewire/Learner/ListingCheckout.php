<?php

namespace App\Livewire\Learner;

use App\Actions\PlaceListingOrder;
use App\Models\MarketplaceListing;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Commander une ANNONCE de producteur.
 * Le Roi du Manioc met en relation et historise — il ne touche jamais l'argent.
 * Le règlement se fait directement entre l'acheteur et le producteur.
 */
#[Layout('components.layouts.learner')]
class ListingCheckout extends Component
{
    public MarketplaceListing $listing;

    public string $quantityText = '';

    public string $contactPhone = '';

    public string $deliveryAddress = '';

    public string $deliveryCity = '';

    public ?string $message = null;

    public function mount(MarketplaceListing $listing): void
    {
        abort_unless($listing->status->value === 'validee', 404);

        $this->listing = $listing;
        $this->contactPhone = (string) auth()->user()->phone;
        $this->deliveryCity = (string) auth()->user()->city;
    }

    protected function rules(): array
    {
        return [
            'quantityText' => ['required', 'string', 'max:80'],
            'contactPhone' => ['required', 'string', 'max:40'],
            'deliveryAddress' => ['required', 'string', 'max:255'],
            'deliveryCity' => ['required', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function placeOrder(PlaceListingOrder $placeOrder)
    {
        $this->validate();

        try {
            $order = $placeOrder->handle(auth()->user(), $this->listing, $this->quantityText, [
                'contact_phone' => $this->contactPhone,
                'delivery_address' => $this->deliveryAddress,
                'delivery_city' => $this->deliveryCity,
                'customer_note' => $this->message,
            ]);
        } catch (ValidationException $e) {
            $this->addError('quantityText', $e->validator->errors()->first());

            return;
        }

        session()->flash('flash', "Demande {$order->reference} envoyée. Le producteur va vous contacter.");

        return $this->redirectRoute('learner.orders', navigate: true);
    }

    public function sellerWhatsapp(): ?string
    {
        return PlaceListingOrder::sellerWhatsapp($this->listing);
    }

    public function render()
    {
        return view('livewire.learner.listing-checkout');
    }
}
