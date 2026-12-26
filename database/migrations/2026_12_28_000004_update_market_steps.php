<?php

use App\Models\SiteContent;
use Illuminate\Database\Migrations\Migration;

/**
 * Mise en relation en 4 étapes (Commander → Discuter → Accord → Réception + avis) : les
 * étapes de « Comment ça marche » (fenêtre du Marché + bloc Le Marché de l'accueil) et
 * l'accroche de la page Produits décrivaient encore l'ancien parcours (devis, collaboration,
 * paiement déclaré). Elles ne sont remplacées que si l'équipe ne les a pas déjà modifiées
 * (titres français d'origine intacts) ; écrit par l'instance (`save()`) pour invalider le
 * cache du site public.
 */
return new class extends Migration
{
    private const OLD_STEP_TITLES = [
        'Trouvez une offre ou un besoin',
        'Entrez en contact',
        'Négociez et confirmez',
        'Échangez en direct',
    ];

    private const OLD_PRODUCTS_LEAD = 'Récoltes, boutures, produits transformés, intrants et élevage : parcourez les lots publiés et demandez un devis directement au producteur.';

    public function up(): void
    {
        $row = SiteContent::where('key', 'marche')->first();
        if (! $row) {
            return;
        }

        $data = $row->data ?? [];
        $changed = false;

        $titles = array_map(fn ($step) => data_get($step, 'title.fr'), $data['steps'] ?? []);
        if ($titles === self::OLD_STEP_TITLES) {
            $data['steps'] = self::steps();
            $changed = true;
        }

        if (data_get($data, 'products_lead.fr') === self::OLD_PRODUCTS_LEAD) {
            $data['products_lead'] = [
                'fr' => 'Récoltes, boutures, produits transformés, intrants et élevage : choisissez un lot et commandez directement au producteur.',
                'en' => data_get($data, 'products_lead.en', ''),
            ];
            $changed = true;
        }

        if ($changed) {
            $row->data = $data;
            $row->save();
        }
    }

    public function down(): void
    {
        // Sans retour : les anciennes étapes décrivent un parcours qui n'existe plus.
    }

    /** Les 4 étapes, en français et en anglais (les mêmes que dans SiteContentSeeder). */
    public static function steps(): array
    {
        return [
            [
                'title' => ['fr' => 'Commandez', 'en' => 'Order'],
                'text' => ['fr' => 'Choisissez un produit et envoyez votre commande au producteur, ou publiez ce que vous recherchez.', 'en' => 'Pick a product and send your order to the producer, or post what you are looking for.'],
            ],
            [
                'title' => ['fr' => 'Discutez', 'en' => 'Talk'],
                'text' => ['fr' => 'Échangez dans la messagerie du site : quantité, prix, date. Le producteur vous fait une proposition.', 'en' => 'Chat on the site about quantity, price and date. The producer sends you an offer.'],
            ],
            [
                'title' => ['fr' => "Mettez-vous d'accord", 'en' => 'Agree'],
                'text' => ['fr' => "Acceptez la proposition, puis réglez le paiement et la livraison entre vous sur WhatsApp. Le site ne touche jamais l'argent.", 'en' => 'Accept the offer, then settle payment and delivery between you on WhatsApp. The site never handles the money.'],
            ],
            [
                'title' => ['fr' => 'Confirmez la réception', 'en' => 'Confirm receipt'],
                'text' => ['fr' => "Marchandise reçue ? L'acheteur le confirme et chacun laisse un avis.", 'en' => 'Goods received? The buyer confirms it and both leave a review.'],
            ],
        ];
    }
};
