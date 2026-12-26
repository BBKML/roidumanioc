<x-mail::message>
# Paiement déclaré par votre acheteur

Bonjour,

Un paiement vient d'être déclaré pour la commande **{{ $cropOrder->product_name }}**
({{ $cropOrder->requested_quantity }} {{ $cropOrder->requested_unit }}).

<x-mail::panel>
**Confirmez uniquement après avoir vérifié la réception réelle du paiement.**
En cas de désaccord, vous pouvez le contester depuis la plateforme.
</x-mail::panel>

<x-mail::button :url="\App\Filament\Espace\Pages\CropOrderDetail::getUrl(['cropOrder' => $cropOrder])">
Vérifier et répondre
</x-mail::button>

Merci,<br>
L'équipe du Roi du Manioc
</x-mail::message>
