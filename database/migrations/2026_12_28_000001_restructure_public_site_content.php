<?php

use App\Models\SiteContent;
use Illuminate\Database\Migrations\Migration;

/**
 * Refonte du site public (un seul site, un Marché à onglets, accueil raccourci) :
 *
 * - nouvelle section CMS `marche` : textes des bandeaux des pages Produits / Producteurs /
 *   Besoins des acheteurs et fenêtre « Comment ça marche » (étapes reprises aussi sur
 *   l'accueil) — jusqu'ici écrits en dur dans les vues ;
 * - boutons du hero de l'accueil : ils mènent désormais aux formations et au marché (le
 *   Placali n'est plus une section de l'accueil, il garde sa page) — le texte n'est remplacé
 *   que s'il est encore celui d'origine, un texte déjà personnalisé par l'équipe est gardé ;
 * - 2ᵉ carte des piliers : « Marketplace » → « Le Marché » (même règle) ;
 * - bouton Placali : il passe de la section Placali de l'accueil (vers /placali) à la page
 *   /placali elle-même, vers Contact (même règle) ;
 * - titres de la Boutique officielle et de la section « Le Marché » de l'accueil (même règle).
 *
 * Écrit par une instance (`save()`), jamais par `where()->update()`, pour que le cache du
 * site public soit invalidé (SiteContent::booted()).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! SiteContent::where('key', 'marche')->exists()) {
            SiteContent::create([
                'key' => 'marche',
                'label' => 'Pages du Marché',
                'position' => (int) SiteContent::max('position') + 1,
                'data' => SiteContent::wrapMonolingual(self::marcheDefaults(), 'marche'),
            ]);
        }

        $this->replaceIfUnchanged('hero', 'button1', 'Découvrir le Placali du Roi', ['fr' => 'Voir les formations', 'en' => 'See the courses']);
        $this->replaceIfUnchanged('hero', 'button2', 'Accéder aux formations', ['fr' => 'Aller au marché', 'en' => 'Go to the market']);
        $this->replaceIfUnchanged('piliers', 'cards.1.title', 'Marketplace', ['fr' => 'Le Marché', 'en' => 'The Market']);
        // Le bouton de la section Placali de l'accueil (vers /placali) devient celui de la page
        // Placali elle-même, vers Contact : « Découvrir le Placali » n'y aurait aucun sens.
        $this->replaceIfUnchanged('placali', 'button', 'Découvrir le Placali du Roi', ['fr' => 'Nous contacter pour commander', 'en' => 'Contact us to order']);
        // /marketplace devient la rubrique « Boutique officielle » du Marché.
        $this->replaceIfUnchanged('marketplace_section', 'eyebrow', 'Marketplace', ['fr' => 'Le Marché', 'en' => 'The Market']);
        $this->replaceIfUnchanged('marketplace_section', 'title', 'Le marché du manioc, en confiance.', ['fr' => 'Boutique officielle & annonces', 'en' => '']);
        $this->replaceIfUnchanged('marketplace_section', 'lead', 'Producteurs vérifiés, prix affichés, livraison organisée. Un aperçu des offres du moment.', ['fr' => 'Boutures, intrants, produits du Roi du Manioc et annonces de nos producteurs, à commander directement.', 'en' => '']);
        $this->replaceIfUnchanged('producteurs_section', 'eyebrow', 'Producteurs & acheteurs', ['fr' => 'Le Marché', 'en' => 'The Market']);
        $this->replaceIfUnchanged('producteurs_section', 'button_producer', 'Devenir producteur', ['fr' => 'Je suis producteur', 'en' => "I'm a producer"]);
        $this->replaceIfUnchanged('producteurs_section', 'button_buyer', 'Devenir acheteur', ['fr' => 'Je suis acheteur', 'en' => "I'm a buyer"]);
    }

    public function down(): void
    {
        // Volontairement sans retour : le texte d'origine d'un bouton n'a plus de sens une
        // fois sa destination changée (même doctrine que localize_site_content_data).
        SiteContent::where('key', 'marche')->first()?->delete();
    }

    /** Valeurs de départ de la section `marche` (les mêmes que dans SiteContentSeeder). */
    private static function marcheDefaults(): array
    {
        return [
            'eyebrow' => 'Le Marché',
            'products_title' => 'Les produits de nos producteurs',
            'products_lead' => 'Récoltes, boutures, produits transformés, intrants et élevage : parcourez les lots publiés et demandez un devis directement au producteur.',
            'producers_title' => 'Producteurs & coopératives',
            'producers_lead' => 'Les exploitations qui vendent sur Le Roi du Manioc : leur zone, leurs offres et l\'avis de leurs acheteurs.',
            'needs_title' => 'Ce que les acheteurs recherchent',
            'needs_lead' => "Producteurs, ces besoins sont peut-être les vôtres à combler. Répondez depuis la plateforme — aucune coordonnée personnelle n'est affichée.",
            'how_title' => 'Comment ça marche',
            'how_lead' => 'Le Roi du Manioc met directement en relation producteurs et acheteurs — aucune commission, aucun intermédiaire sur la transaction.',
            'steps' => [
                ['title' => 'Trouvez une offre ou un besoin', 'text' => 'Parcourez les produits et les producteurs, ou publiez ce que vous recherchez, par produit et par zone.'],
                ['title' => 'Entrez en contact', 'text' => "Envoyez une demande et échangez directement avec l'autre partie dans la messagerie intégrée."],
                ['title' => 'Négociez et confirmez', 'text' => 'Recevez une proposition de prix et de quantité, puis confirmez pour valider la collaboration.'],
                ['title' => 'Échangez en direct', 'text' => "Organisez la livraison et le paiement entre vous — la plateforme ne touche jamais l'argent."],
            ],
        ];
    }

    private function replaceIfUnchanged(string $key, string $path, string $oldFr, array $new): void
    {
        $row = SiteContent::where('key', $key)->first();
        if (! $row) {
            return;
        }

        $data = $row->data ?? [];
        if (data_get($data, $path.'.fr') !== $oldFr) {
            return;
        }

        data_set($data, $path, $new);
        $row->data = $data;
        $row->save();
    }
};
