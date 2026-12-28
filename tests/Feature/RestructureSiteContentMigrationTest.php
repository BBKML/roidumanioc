<?php

namespace Tests\Feature;

use App\Models\SiteContent;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Migration ponctuelle de la refonte du site public : elle crée la section `marche` et ne
 * remplace un texte que s'il est encore celui d'origine — un texte déjà personnalisé par
 * l'équipe reste intact.
 */
class RestructureSiteContentMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function runMigration(): void
    {
        $migration = require database_path('migrations/2026_12_28_000001_restructure_public_site_content.php');
        $migration->up();
    }

    private function setField(string $key, string $path, string $fr): void
    {
        $row = SiteContent::where('key', $key)->firstOrFail();
        $data = $row->data;
        data_set($data, $path, ['fr' => $fr, 'en' => '']);
        $row->data = $data;
        $row->save();
    }

    public function test_it_replaces_untouched_defaults_and_keeps_edited_texts(): void
    {
        $this->seed(SiteContentSeeder::class);
        SiteContent::where('key', 'marche')->firstOrFail()->delete();
        $this->setField('hero', 'button1', 'Découvrir le Placali du Roi');   // texte d'origine
        $this->setField('hero', 'button2', 'Voir nos cours');                // texte personnalisé
        $this->setField('placali', 'button', 'Commander le Placali du Roi'); // texte personnalisé

        $this->runMigration();
        Cache::flush();

        $this->assertSame('Voir les formations', SiteContent::section('hero')['button1']);
        $this->assertSame('Voir nos cours', SiteContent::section('hero')['button2']);
        $this->assertSame('Commander le Placali du Roi', SiteContent::section('placali')['button']);
        $this->assertSame('Comment ça marche', SiteContent::section('marche')['how_title']);
        $this->assertCount(4, SiteContent::section('marche')['steps']);
    }

    public function test_it_does_not_duplicate_an_existing_marche_section(): void
    {
        $this->seed(SiteContentSeeder::class);

        $this->runMigration();

        $this->assertSame(1, SiteContent::where('key', 'marche')->count());
    }
}
