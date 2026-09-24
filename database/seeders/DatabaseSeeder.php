<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Contenu de base — toujours exécuté (aussi en production).
     * Pour la démo (inscriptions, paiements à vérifier) :
     *   php artisan db:seed --class=DemoSeeder
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            FormationSeeder::class,
            CatalogSeeder::class,
            CommunitySeeder::class,
            PaymentSettingSeeder::class,
            SiteContentSeeder::class,
        ]);

        if (app()->environment('local', 'testing')) {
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
