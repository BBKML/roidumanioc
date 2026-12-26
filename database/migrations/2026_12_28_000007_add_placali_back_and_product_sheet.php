<?php

use App\Models\SiteContent;
use Illuminate\Database\Migrations\Migration;

/**
 * Page /placali, à partir de l'étiquette du dos du sachet fournie par le client :
 *  - une vue « Dos » (img/placali-dos.jpg : la face avant retournée, étiquette du dos posée
 *    à la place de celle de devant) est insérée juste après « Face avant » dans la
 *    visionneuse — seulement si les vues suivantes sont encore celles d'origine ;
 *  - la fiche produit sous le bandeau (description, ingrédients, conservation, origine,
 *    mode de préparation, quantité d'eau) est remplie champ par champ, seulement si vide.
 * Écrit par l'instance (`save()`) pour invalider le cache du site public.
 */
return new class extends Migration
{
    public const BACK_VIEW = [
        'label' => ['fr' => 'Dos', 'en' => 'Back'],
        'image' => ['src' => 'img/placali-dos.jpg', 'alt' => 'Dos du sachet de Placali du Roi : description, ingrédients, conservation et mode de préparation'],
    ];

    /**
     * Photos des vues 2 et 3 posées par 2026_12_28_000006 (la 1re a pu être remplacée par une
     * photo de l'équipe). Comparées par nom de fichier : un enregistrement dans le back-office
     * recopie les photos livrées (img/…) en storage/site-content/seed-…-<nom>.
     */
    private const DEFAULT_TAIL = ['placali-sachet.jpg', 'placali-champ.jpg'];

    public const SHEET = [
        'info_eyebrow' => ['fr' => 'Fiche produit', 'en' => 'Product sheet'],
        'info_title' => ['fr' => 'Tout savoir sur le Placali du Roi', 'en' => "All about the King's Placali"],
        'description' => [
            'fr' => "Fabriqué à partir de manioc soigneusement sélectionné, le Placali du Roi vous permet de retrouver le vrai goût du placali tout en bénéficiant d'un produit pratique, facile à conserver et rapide à préparer.",
            'en' => "Made from carefully selected cassava, the King's Placali brings you the true taste of placali in a practical product that is easy to store and quick to prepare.",
        ],
        'ingredients' => [
            'fr' => ['100 % manioc naturel', 'Sans conservateur', 'Sans additif'],
            'en' => ['100% natural cassava', 'No preservatives', 'No additives'],
        ],
        'conservation' => [
            'fr' => "Conserver dans un endroit sec et à l'abri de l'humidité. Bien refermer après ouverture.",
            'en' => 'Store in a dry place, away from moisture. Close tightly after opening.',
        ],
        'origin' => ['fr' => "Produit et transformé en Côte d'Ivoire", 'en' => "Produced and processed in Côte d'Ivoire"],
        'prep_title' => ['fr' => 'Mode de préparation', 'en' => 'How to prepare it'],
        'prep_steps' => [
            'fr' => [
                "Mélangez la farine de placali dans 2,5 à 3 litres d'eau.",
                'Versez le mélange dans une casserole.',
                'Faites cuire à feu moyen en remuant régulièrement.',
                "Continuez à remuer jusqu'à obtenir un placali lisse.",
                'Servez chaud avec la sauce de votre choix.',
            ],
            'en' => [
                'Mix the placali flour into 2.5 to 3 litres of water.',
                'Pour the mixture into a saucepan.',
                'Cook over medium heat, stirring regularly.',
                'Keep stirring until the placali is smooth.',
                'Serve hot with the sauce of your choice.',
            ],
        ],
        'water' => ['fr' => '2,5 à 3 L', 'en' => '2.5 to 3 L'],
    ];

    public function up(): void
    {
        $row = SiteContent::where('key', 'placali')->first();
        if (! $row) {
            return;
        }

        $data = $row->data ?? [];
        $changed = false;

        foreach (self::SHEET as $field => $value) {
            if (blank(data_get($data, $field.'.fr'))) {
                $data[$field] = $value;
                $changed = true;
            }
        }

        $views = array_values($data['views'] ?? []);
        $files = array_map(fn ($view) => basename((string) data_get($view, 'image.src')), $views);
        $isDefaultTail = count($views) === 3
            && str_ends_with($files[1], self::DEFAULT_TAIL[0])
            && str_ends_with($files[2], self::DEFAULT_TAIL[1])
            && ! str_ends_with($files[0], basename(self::BACK_VIEW['image']['src']));
        if ($isDefaultTail) {
            array_splice($views, 1, 0, [self::BACK_VIEW]);
            $data['views'] = $views;
            $changed = true;
        }

        if ($changed) {
            $row->data = $data;
            $row->save();
        }
    }

    public function down(): void
    {
        $row = SiteContent::where('key', 'placali')->first();
        if (! $row) {
            return;
        }

        $data = $row->data ?? [];
        foreach (self::SHEET as $field => $value) {
            if (($data[$field] ?? null) === $value) {
                unset($data[$field]);
            }
        }
        $data['views'] = array_values(array_filter(
            $data['views'] ?? [],
            fn ($view) => ! str_ends_with((string) data_get($view, 'image.src'), basename(self::BACK_VIEW['image']['src'])),
        ));

        $row->data = $data;
        $row->save();
    }
};
