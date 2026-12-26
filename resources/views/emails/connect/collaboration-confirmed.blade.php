<x-mail::message>
# Accord conclu

Bonjour,

Vous êtes d'accord pour **{{ $connectionRequest->productLabel() }}**.

<x-mail::panel>
Prochaine étape : organisez le paiement et la livraison directement entre vous — un bouton
WhatsApp vous attend sur la page de l'affaire. Une fois la marchandise reçue, l'acheteur le
confirme sur la plateforme et chacun peut laisser un avis.
</x-mail::panel>

<x-mail::button :url="\App\Filament\Espace\Pages\ConnectionRequestDetail::getUrl(['connectionRequest' => $connectionRequest])">
Voir l'affaire
</x-mail::button>

Merci,<br>
L'équipe du Roi du Manioc
</x-mail::message>
