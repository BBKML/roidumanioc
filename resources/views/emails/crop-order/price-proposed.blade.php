<x-mail::message>
# {{ $isFirst ? 'Prix reçu pour votre commande' : 'Nouveau prix proposé' }}

Bonjour,

**{{ $actor->name }}** {{ $isFirst ? 'a fixé le prix' : 'propose un nouveau prix' }}
pour **{{ $cropOrder->product_name }}**.

<x-mail::panel>
Prix du produit : {{ number_format((float) $cropOrder->product_price_total, 0, ',', ' ') }} FCFA<br>
Frais de livraison : {{ number_format((float) $cropOrder->delivery_fee_agreed, 0, ',', ' ') }} FCFA<br>
**Total : {{ number_format((float) ($cropOrder->product_price_total + $cropOrder->delivery_fee_agreed), 0, ',', ' ') }} FCFA**
</x-mail::panel>

Vous pouvez accepter ce prix (la commande sera confirmée) ou le refuser (le producteur pourra
soumettre un nouveau prix).

<x-mail::button :url="\App\Filament\Espace\Pages\CropOrderDetail::getUrl(['cropOrder' => $cropOrder])">
Voir la proposition
</x-mail::button>

Merci,<br>
L'équipe du Roi du Manioc
</x-mail::message>
