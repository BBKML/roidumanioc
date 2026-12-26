<?php

namespace Tests\Feature;

use App\Models\SiteContent;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Migration ponctuelle « un bandeau modifiable par page » : elle crée les sections des pages
 * Formations / Communauté / Contact / erreurs en RECOPIANT ce qui était déjà saisi, et ne
 * remplit un champ que s'il est encore vide — rien de ce que l'équipe a écrit n'est perdu.
 */
class PageHeroContentMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): object
    {
        return require database_path('migrations/2026_12_28_000002_add_page_hero_content.php');
    }

    /** Remet une section dans l'état d'avant la migration (données brutes, par l'instance). */
    private function writeSection(string $key, array $data): void
    {
        $row = SiteContent::where('key', $key)->firstOrFail();
        $row->data = $data;
        $row->save();
    }

    private function seedPreviousState(): void
    {
        $this->seed(SiteContentSeeder::class);
        SiteContent::whereIn('key', ['formations_page', 'communaute_page', 'contact', 'erreurs'])->get()->each->delete();

        $this->writeSection('formations_section', [
            'eyebrow' => ['fr' => 'Formations', 'en' => ''],
            'title' => ['fr' => 'Nos cours personnalisés', 'en' => 'Our own courses'],
            'lead' => ['fr' => 'Texte saisi par l\'équipe.', 'en' => ''],
            'image' => ['src' => 'site-content/photo-equipe.jpg', 'alt' => 'Photo choisie'],
        ]);
        $this->writeSection('communaute', [
            'eyebrow' => ['fr' => 'La communauté', 'en' => ''],
            'title' => ['fr' => 'Ensemble', 'en' => ''],
            'lead' => ['fr' => 'Intro de la page communauté.', 'en' => ''],
            'image' => ['src' => 'img/communaute-champ.jpg', 'alt' => ''],
        ]);
        $fondateur = SiteContent::where('key', 'fondateur')->firstOrFail()->data;
        $fondateur['button'] = ['fr' => 'Mes formations', 'en' => ''];
        $this->writeSection('fondateur', $fondateur);
        $legal = SiteContent::where('key', 'legal')->firstOrFail()->data;
        unset($legal['notice_title'], $legal['privacy_title'], $legal['charter_title']);
        $this->writeSection('legal', $legal);
    }

    public function test_it_moves_the_page_heroes_out_of_the_home_sections_without_losing_anything(): void
    {
        $this->seedPreviousState();

        $this->migration()->up();
        Cache::flush();

        $page = SiteContent::where('key', 'formations_page')->firstOrFail()->data;
        $this->assertSame(['fr' => 'Nos cours personnalisés', 'en' => 'Our own courses'], $page['title']);
        $this->assertSame('site-content/photo-equipe.jpg', $page['image']['src']);
        $this->assertSame('Voir le catalogue', $page['button1']['fr']);
        $this->assertSame('Browse the catalogue', $page['button1']['en']);
        $this->assertArrayNotHasKey('image', SiteContent::where('key', 'formations_section')->firstOrFail()->data);

        $this->assertSame('Intro de la page communauté.', SiteContent::section('communaute_page')['lead']);
        $this->assertArrayNotHasKey('lead', SiteContent::where('key', 'communaute')->firstOrFail()->data);

        $this->assertSame('Écrivez-nous', SiteContent::section('contact')['title']);
        $this->assertSame("Cette page s'est égarée en chemin.", SiteContent::section('erreurs')['not_found_title']);
        $this->assertSame('Mentions légales', SiteContent::section('legal')['notice_title']);

        // Un texte déjà saisi n'est jamais remplacé.
        $this->assertSame('Mes formations', SiteContent::section('fondateur')['button']);

        $this->get('/formations')->assertOk()->assertSee('Nos cours personnalisés')->assertSee('Voir le catalogue');
    }

    public function test_running_it_twice_changes_nothing(): void
    {
        $this->seedPreviousState();

        $this->migration()->up();
        $this->writeSection('contact', ['title' => ['fr' => 'Parlons-en', 'en' => '']] + SiteContent::where('key', 'contact')->firstOrFail()->data);
        $this->migration()->up();

        $this->assertSame(1, SiteContent::where('key', 'formations_page')->count());
        $this->assertSame('Parlons-en', SiteContent::where('key', 'contact')->firstOrFail()->data['title']['fr']);
    }

    public function test_down_gives_the_home_sections_back_their_fields(): void
    {
        $this->seedPreviousState();
        $migration = $this->migration();
        $migration->up();

        $migration->down();

        $this->assertSame('site-content/photo-equipe.jpg', SiteContent::where('key', 'formations_section')->firstOrFail()->data['image']['src']);
        $this->assertSame('Intro de la page communauté.', SiteContent::where('key', 'communaute')->firstOrFail()->data['lead']['fr']);
        $this->assertFalse(SiteContent::where('key', 'formations_page')->exists());
    }
}
