<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Contenu de base — toujours exécuté (aussi en production) : catalogue/CMS de départ,
     * modifiable ensuite depuis le back-office (formations, boutique, "Contenu du site",
     * Paramètres → coordonnées de paiement — celles posées par PaymentSettingSeeder sont
     * des numéros PLACEHOLDER à remplacer avant d'accepter un vrai paiement).
     * Pour la démo (inscriptions, paiements à vérifier) :
     *   php artisan db:seed --class=DemoSeeder
     */
    public function run(): void
    {
        $this->call([
            FormationSeeder::class,
            CatalogSeeder::class,
            CommunitySeeder::class,
            PaymentSettingSeeder::class,
            SiteContentSeeder::class,
        ]);

        // UserSeeder crée des comptes à mot de passe DEVINABLE ("admin"/"demo", documentés
        // en clair dans le README) — pratique en local, mais un compte admin avec un mot de
        // passe public sur un site en ligne est une faille immédiate. Réservé à local/testing,
        // comme DemoSeeder/MarketplaceDemoSeeder ci-dessous. Le premier admin de production se
        // crée avec `php artisan app:create-admin` (voir README → Déploiement LWS).
        if (app()->environment('local', 'testing')) {
            $this->call(UserSeeder::class);
            $this->call(DemoSeeder::class);
        }

        // Données de démo du catalogue producteurs/acheteurs (noms/prix repris des
        // maquettes Stitch) : contrairement à DemoSeeder, jamais en 'testing' — les tests
        // qui appellent $this->seed() attendent une base vierge de tout ProducerProfile/
        // CropOffer en dehors de leurs propres fixtures (ex. HomePageTest::test_home_shows_
        // the_live_community_indicator_when_data_exists compte les producteurs vérifiés).
        if (app()->environment('local')) {
            $this->call(MarketplaceDemoSeeder::class);
        }
    }
}
