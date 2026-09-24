<?php

namespace Database\Seeders;

use App\Enums\CropOrderStatus;
use App\Enums\ReviewDirection;
use App\Models\BuyerProfile;
use App\Models\CropOffer;
use App\Models\CropOfferPhoto;
use App\Models\CropOfferPriceTier;
use App\Models\CropOrder;
use App\Models\ProducerProfile;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Données de démonstration du catalogue producteurs/acheteurs (§7/§14), reprises
 * fidèlement des maquettes Stitch (`stitch_le_roi_du_manioc/`) — mêmes noms de
 * producteurs/coopératives, acheteurs, produits, prix et grilles tarifaires que les
 * écrans "homepage_publique"/"catalogue_produits_b2b"/"détail_produit"/
 * "profil_producteur_ferme_bakayoko". NE PAS exécuter en production (appelé depuis
 * DatabaseSeeder uniquement en local/testing, même garde que DemoSeeder).
 *
 * Deux commandes canoniques distinctes (l'écran Stitch source réutilisait le même numéro
 * "CMD-2025-0842" pour deux transactions différentes selon l'écran — tranché ici en
 * gardant les deux comme des commandes séparées plutôt que de forcer une cohérence qui
 * n'existe pas dans la source) :
 *  - Ferme Bakayoko & Frères → Minoterie Moderne d'Abidjan : 50T Farine HQCF (la version la
 *    plus reprise dans les écrans RFQ/messages/facturation Stitch).
 *  - Ferme Bakayoko & Frères → Grands Moulins d'Abidjan : 50T Manioc Frais Bocou 1.
 */
class MarketplaceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $producers = $this->seedProducers();
        $buyers = $this->seedBuyers();

        $this->seedCompletedOrdersAndReviews($producers, $buyers);
    }

    /** @return array<string, ProducerProfile> */
    protected function seedProducers(): array
    {
        $rows = [
            'bakayoko' => [
                'name' => 'Sékou Bakayoko', 'email' => 's.bakayoko@ferme-bakayoko.ci',
                'business_name' => 'Ferme Bakayoko & Frères', 'rccm_number' => 'CI-KGO-2018-B-1429',
                'zone' => 'Korhogo, Région du Poro', 'activity_type' => 'recolte',
                'years_active' => 6, 'verified' => true,
                'cover_image' => 'bakayoko-cover.jpg',
                'bio' => "Coopérative agricole du Poro spécialisée dans le manioc frais d'exportation, la farine panifiable HQCF et les boutures certifiées. Agrément export CEEAC-UEMOA.",
                'capacity_note' => 'Capacité de récolte : 4 500 T/an — lavage, séchage et calibrage sur site.',
                'showcase' => [
                    ['label' => 'Superficie certifiée', 'value' => '850 Ha'],
                    ['label' => 'Capacité récolte', 'value' => '4 500 T/an'],
                    ['label' => 'Taux de conformité', 'value' => '99,2 %'],
                ],
                // Les 6 lots exacts de la fiche Stitch "profil_producteur_ferme_bakayoko" —
                // prix, stocks, MOQ et badges repris tels quels.
                'offers' => [
                    [
                        'product_name' => 'Manioc Frais d\'Exportation — Variété Bocou 1', 'variety' => 'Bocou 1',
                        'quality_grade' => 'Grade A Export', 'unit' => 'sac', 'quantity' => 250, 'min_order_quantity' => 10,
                        'price_indicative' => 8000, 'location' => 'Korhogo, Côte d\'Ivoire',
                        'description' => "Tubercules lavés et calibrés, humidité < 65% au chargement, teneur en amidon > 32%. Sacs export perforés de 50 kg. Récolte janvier 2025.",
                        'photo' => 'bakayoko-manioc-frais-bocou1.jpg',
                        'tiers' => [[10, 8500], [50, 8000], [200, 7200]],
                    ],
                    [
                        'product_name' => 'Boutures Saines Bocou 1 (tiges 1 m)', 'variety' => 'Bocou 1',
                        'quality_grade' => 'Semences certifiées', 'unit' => 'unite', 'quantity' => 500, 'min_order_quantity' => 50,
                        'price_indicative' => 1200, 'location' => 'Korhogo, Côte d\'Ivoire',
                        'description' => 'Fagot de 50 tiges de 1 mètre, sélection variétale contrôlée.',
                        'photo' => 'bakayoko-boutures-bocou1.jpg',
                        'tiers' => [],
                    ],
                    [
                        'product_name' => 'Cossettes Séchées Provenderie & Fécule', 'variety' => null,
                        'quality_grade' => 'Humidité < 12% · Amidon > 72%', 'unit' => 'tonne', 'quantity' => 120, 'min_order_quantity' => 10,
                        'price_indicative' => 110000, 'location' => 'Korhogo, Côte d\'Ivoire',
                        'description' => 'Big bag 1 tonne ou vrac — pour provenderie et féculerie industrielle.',
                        'photo' => 'bakayoko-cossettes.jpg',
                        'tiers' => [],
                    ],
                    [
                        'product_name' => 'Farine Panifiable de Manioc HQCF Extra-Fine', 'variety' => null,
                        'quality_grade' => 'Norme HQCF Tamis 0,25mm', 'unit' => 'tonne', 'quantity' => 15, 'min_order_quantity' => 2,
                        'price_indicative' => 365000, 'location' => 'Korhogo, Côte d\'Ivoire',
                        'description' => "Farine extra-fine, tamis < 0,25 mm, humidité < 10%. Sacs kraft micro-perforés de 25 kg. Norme Codex Stan 176.",
                        'photo' => 'bakayoko-farine-hqcf.jpg',
                        'tiers' => [[2, 380000], [10, 365000]],
                    ],
                    [
                        'product_name' => 'Manioc Frais Bocou 2 (Pour Fécule)', 'variety' => 'Bocou 2',
                        'quality_grade' => 'Usage Industriel', 'unit' => 'sac', 'quantity' => 400, 'min_order_quantity' => 50,
                        'price_indicative' => 7200, 'location' => 'Korhogo, Côte d\'Ivoire',
                        'description' => 'Variété à forte teneur en amidon, destinée à la féculerie industrielle.',
                        'photo' => 'bakayoko-manioc-bocou2.jpg',
                        'tiers' => [],
                    ],
                    [
                        'product_name' => 'Boutures Sélectionnées IITA 419', 'variety' => 'IITA 419',
                        'quality_grade' => 'Résistant Mosaïque Africaine', 'unit' => 'unite', 'quantity' => 300, 'min_order_quantity' => 50,
                        'price_indicative' => 1400, 'location' => 'Korhogo, Côte d\'Ivoire',
                        'description' => '50 tiges calibrées d\'1 mètre par fagot.',
                        'photo' => 'bakayoko-boutures-iita419.jpg',
                        'tiers' => [],
                    ],
                ],
            ],
            'dabou' => [
                'name' => 'Aya Kouassi', 'email' => 'contact@cooperative-dabou.ci',
                'business_name' => 'Coopérative Féminine Dabou', 'rccm_number' => null,
                'zone' => 'Grand-Lahou, Côte d\'Ivoire', 'activity_type' => 'transforme',
                'years_active' => 4, 'verified' => true,
                'bio' => "Union de productrices transformant l'attiéké traditionnel en filière courte, export sous vide.",
                'capacity_note' => null, 'showcase' => [],
                'offers' => [[
                    'product_name' => 'Attiéké Traditionnel d\'Exportation Sous Vide', 'variety' => null,
                    'quality_grade' => 'Certifié Export A+', 'unit' => 'kg', 'quantity' => 1800, 'min_order_quantity' => 100,
                    'price_indicative' => 1200, 'location' => 'Grand-Lahou, Côte d\'Ivoire',
                    'description' => "Cartons de 20 kg sous vide, DLC 18 mois, certifié halal.",
                    'photo' => 'dabou-attieke.jpg', 'tiers' => [],
                ]],
            ],
            'agro_centre' => [
                'name' => 'Paul Mbarga', 'email' => 'contact@agro-industrie-centre.cm',
                'business_name' => 'Agro-Industrie du Centre', 'rccm_number' => null,
                'zone' => 'Bafia, Cameroun', 'activity_type' => 'transforme',
                'years_active' => 8, 'verified' => false,
                'bio' => 'Minoterie régionale spécialisée dans la farine de manioc panifiable HQCF.',
                'capacity_note' => null, 'showcase' => [],
                'offers' => [[
                    'product_name' => 'Farine de Manioc Panifiable HQCF', 'variety' => null,
                    'quality_grade' => 'Norme UEMOA', 'unit' => 'tonne', 'quantity' => 45, 'min_order_quantity' => 2,
                    'price_indicative' => 380000, 'location' => 'Bafia, Cameroun',
                    'description' => 'Sacs laminés de 25 kg, sans gluten, tamis < 0,25 mm.',
                    'photo' => 'agro-centre-farine.jpg', 'tiers' => [],
                ]],
            ],
            'agri_benin' => [
                'name' => 'Fabrice Dossou', 'email' => 'contact@pepiniere-agribenin.bj',
                'business_name' => 'Pépinière Agri-Bénin', 'rccm_number' => null,
                'zone' => 'Bohicon, Bénin', 'activity_type' => 'bouture',
                'years_active' => 3, 'verified' => false,
                'bio' => 'Multiplication de boutures certifiées IITA/CNRA, haute résistance à la mosaïque africaine.',
                'capacity_note' => null, 'showcase' => [],
                'offers' => [[
                    'product_name' => 'Boutures Saines de Manioc — Variété IITA 419', 'variety' => 'IITA 419',
                    'quality_grade' => 'Audit IITA Certifié', 'unit' => 'unite', 'quantity' => 500, 'min_order_quantity' => 10,
                    'price_indicative' => 15000, 'location' => 'Bohicon, Bénin',
                    'description' => 'Lot de 100 faisceaux (1 000 boutures d\'1 mètre), rendement > 30T/ha.',
                    'photo' => 'agribenin-boutures.jpg', 'tiers' => [],
                ]],
            ],
            'sahel_agro' => [
                'name' => 'Issa Coulibaly', 'email' => 'contact@sahel-agro-negoce.ci',
                'business_name' => 'Sahel Agro Négoce', 'rccm_number' => null,
                'zone' => 'Bouaké, Vallée du Bandama', 'activity_type' => 'transforme',
                'years_active' => 5, 'verified' => false,
                'bio' => 'Négoce de cossettes séchées pour provenderie et féculerie industrielle.',
                'capacity_note' => null, 'showcase' => [],
                'offers' => [[
                    'product_name' => 'Cossettes Séchées pour Provenderie & Amidon', 'variety' => null,
                    'quality_grade' => null, 'unit' => 'tonne', 'quantity' => 120, 'min_order_quantity' => 10,
                    'price_indicative' => 110000, 'location' => 'Bouaké, Côte d\'Ivoire',
                    'description' => 'Teneur en amidon > 72%, vrac ou big bags. Tarif dégressif dès 50T.',
                    'photo' => 'sahel-cossettes.jpg', 'tiers' => [],
                ]],
            ],
            'san_pedro' => [
                'name' => 'Marc Dibi', 'email' => 'contact@meuniere-sanpedro.ci',
                'business_name' => 'Société Meunière de San Pedro', 'rccm_number' => null,
                'zone' => 'Port de San Pedro, Côte d\'Ivoire', 'activity_type' => 'transforme',
                'years_active' => 10, 'verified' => true,
                'bio' => "Extraction industrielle d'amidon natif, qualité export.",
                'capacity_note' => null, 'showcase' => [],
                'offers' => [[
                    'product_name' => 'Amidon Natif Industriel Extra-Blanc (99,8%)', 'variety' => null,
                    'quality_grade' => 'Qualité Export ISO', 'unit' => 'tonne', 'quantity' => 65, 'min_order_quantity' => 5,
                    'price_indicative' => 420000, 'location' => 'San Pedro, Côte d\'Ivoire',
                    'description' => 'Sacs polyéthylène de 25 kg, qualité pharmaceutique, FOB San Pedro.',
                    'photo' => 'sanpedro-amidon.jpg', 'tiers' => [],
                ]],
            ],
        ];

        $result = [];
        foreach ($rows as $key => $r) {
            $user = User::updateOrCreate(
                ['email' => $r['email']],
                [
                    'name' => $r['name'], 'password' => Hash::make('demo'),
                    'role' => 'apprenant', 'status' => 'actif', 'email_verified_at' => now(),
                    'joined_at' => now()->subMonths(random_int(3, 30)),
                ]
            );

            $profile = ProducerProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'business_name' => $r['business_name'], 'rccm_number' => $r['rccm_number'],
                    'zone' => $r['zone'], 'activity_type' => $r['activity_type'],
                    'years_active' => $r['years_active'], 'bio' => $r['bio'],
                    'capacity_note' => $r['capacity_note'], 'showcase' => $r['showcase'],
                    'cover_image_path' => isset($r['cover_image']) ? $this->copyDemoPhoto($r['cover_image']) : null,
                ]
            );

            if ($r['verified'] && ! $profile->isVerified()) {
                $profile->forceFill(['verified_at' => now()->subMonths(2)])->save();
            }

            foreach ($r['offers'] as $o) {
                $offer = CropOffer::updateOrCreate(
                    ['producer_profile_id' => $profile->id, 'product_name' => $o['product_name']],
                    [
                        'variety' => $o['variety'], 'quality_grade' => $o['quality_grade'],
                        'quantity' => $o['quantity'], 'min_order_quantity' => $o['min_order_quantity'],
                        'unit' => $o['unit'], 'price_indicative' => $o['price_indicative'],
                        'location' => $o['location'], 'is_available' => true,
                        'description' => $o['description'], 'status' => 'publiee',
                    ]
                );

                // Toujours réaligné sur la photo Stitch exacte (pas seulement à la création)
                // — un re-seed après une correction d'image ne doit pas laisser l'ancienne
                // photo générique en place.
                $offer->photos()->delete();
                CropOfferPhoto::create([
                    'crop_offer_id' => $offer->id,
                    'path' => $this->copyDemoPhoto($o['photo']),
                    'position' => 0,
                ]);

                $offer->priceTiers()->delete();
                foreach ($o['tiers'] as $position => [$minQty, $price]) {
                    CropOfferPriceTier::create([
                        'crop_offer_id' => $offer->id, 'min_quantity' => $minQty,
                        'price' => $price, 'position' => $position,
                    ]);
                }
            }

            $result[$key] = $profile;
        }

        return $result;
    }

    /** @return array<string, BuyerProfile> */
    protected function seedBuyers(): array
    {
        $rows = [
            'minoterie' => [
                'name' => 'Désiré Kouamé', 'email' => 'd.kouame@minoterie-moderne.ci',
                'company_name' => 'Minoterie Moderne d\'Abidjan', 'buyer_type' => 'transformateur',
                'zone' => 'Zone Portuaire de Vridi, Abidjan',
            ],
            'grands_moulins' => [
                'name' => 'Ibrahim Kouamé', 'email' => 'i.kouame@grands-moulins-abidjan.ci',
                'company_name' => 'Grands Moulins d\'Abidjan', 'buyer_type' => 'transformateur',
                'zone' => 'Abidjan, Côte d\'Ivoire',
            ],
            'nouvelle_brasserie' => [
                'name' => 'Christelle Ahoua', 'email' => 'c.ahoua@nouvelle-brasserie.ci',
                'company_name' => 'Nouvelle Brasserie de Côte d\'Ivoire', 'buyer_type' => 'transformateur',
                'zone' => 'Yopougon, Abidjan',
            ],
        ];

        $result = [];
        foreach ($rows as $key => $r) {
            $user = User::updateOrCreate(
                ['email' => $r['email']],
                [
                    'name' => $r['name'], 'password' => Hash::make('demo'),
                    'role' => 'apprenant', 'status' => 'actif', 'email_verified_at' => now(),
                    'joined_at' => now()->subMonths(random_int(3, 24)),
                ]
            );

            $result[$key] = BuyerProfile::updateOrCreate(
                ['user_id' => $user->id],
                ['company_name' => $r['company_name'], 'buyer_type' => $r['buyer_type'], 'zone' => $r['zone']]
            );
        }

        return $result;
    }

    /**
     * Deux commandes CropOrder déjà livrées, pour que les KPI de la fiche producteur
     * (volume livré, note moyenne) ne soient pas à zéro — et un avis vérifié par acheteur,
     * repris du texte Stitch (« Rendement farine excellent »/« Bon respect des délais »).
     *
     * @param  array<string, ProducerProfile>  $producers
     * @param  array<string, BuyerProfile>  $buyers
     */
    protected function seedCompletedOrdersAndReviews(array $producers, array $buyers): void
    {
        $bakayoko = $producers['bakayoko'];
        $farine = $bakayoko->cropOffers()->where('product_name', 'like', 'Farine Panifiable%')->first();
        $maniocFrais = $bakayoko->cropOffers()->where('product_name', 'like', 'Manioc Frais%')->first();

        $orderHqcf = CropOrder::updateOrCreate(
            ['crop_offer_id' => $farine->id, 'buyer_profile_id' => $buyers['minoterie']->id],
            [
                'producer_profile_id' => $bakayoko->id,
                'product_name' => $farine->product_name, 'requested_quantity' => 50, 'requested_unit' => 'tonne',
                'delivery_location' => 'Zone Portuaire de Vridi, Abidjan', 'payment_method' => 'Virement bancaire',
                'quality_expected' => 'Humidité < 10%, amidon > 82%',
                'status' => CropOrderStatus::Livree->value,
                'product_price_total' => 18250000, 'delivery_fee_agreed' => 1000000, 'total_amount' => 19250000,
                'accepted_at' => now()->subDays(20), 'confirmed_at' => now()->subDays(15),
                'delivered_at' => now()->subDays(2),
                'self_arranged_mode' => 'producteur', 'self_arranged_at' => now()->subDays(15),
            ]
        );

        $orderManioc = CropOrder::updateOrCreate(
            ['crop_offer_id' => $maniocFrais->id, 'buyer_profile_id' => $buyers['grands_moulins']->id],
            [
                'producer_profile_id' => $bakayoko->id,
                'product_name' => $maniocFrais->product_name, 'requested_quantity' => 875, 'requested_unit' => 'sac',
                'delivery_location' => 'Abidjan, Côte d\'Ivoire', 'payment_method' => 'Mobile Money',
                'status' => CropOrderStatus::Livree->value,
                'product_price_total' => 7000000, 'delivery_fee_agreed' => 300000, 'total_amount' => 7300000,
                'accepted_at' => now()->subDays(30), 'confirmed_at' => now()->subDays(26),
                'delivered_at' => now()->subDays(18),
                'self_arranged_mode' => 'acheteur', 'self_arranged_at' => now()->subDays(26),
            ]
        );

        foreach ([
            [$orderHqcf, $buyers['minoterie']->user, "Rendement farine excellent, taux d'extraction supérieur à nos standards habituels. Livraison conforme au contrat.", 5],
            [$orderManioc, $buyers['grands_moulins']->user, 'Bonne tenue des tubercules au transport, respect des délais annoncés.', 4],
        ] as [$order, $raterUser, $comment, $rating]) {
            Review::updateOrCreate(
                ['crop_order_id' => $order->id, 'rater_id' => $raterUser->id],
                [
                    'ratee_id' => $bakayoko->user_id, 'direction' => ReviewDirection::AcheteurVersProducteur->value,
                    'rating' => $rating,
                    'criteria' => ['qualite' => $rating, 'quantite' => $rating, 'respect_engagements' => $rating, 'ponctualite' => $rating, 'communication' => $rating],
                    'comment' => $comment,
                ]
            );
        }
    }

    /**
     * Les fichiers `crop-offers/stitch/*.jpg` sont les photographies EXACTES utilisées par
     * les maquettes Stitch (téléchargées une fois depuis leurs URL Google `aida-public`
     * d'origine, ephémères et non redistribuables en l'état — voir CLAUDE.md) : jamais de
     * hotlink vers un hôte tiers non maîtrisé, le principe d'auto-hébergement déjà en
     * place pour Leaflet s'applique ici aussi. Les fichiers sont déjà présents dans le
     * dépôt (`storage/app/public/crop-offers/stitch/`) — cette méthode ne fait que
     * retourner le chemin relatif attendu par `CropOfferPhoto.path`/`ProducerProfile.
     * cover_image_path`, sans jamais retélécharger quoi que ce soit à l'exécution.
     */
    protected function copyDemoPhoto(string $filename): string
    {
        return 'crop-offers/stitch/'.$filename;
    }
}
