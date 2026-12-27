<?php

namespace Tests\Feature;

use App\Models\SiteContent;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Migration « Contenu du site en liste » : chaque section reçoit sa page et sa position (rien
 * ne bouge sur le site), les cartes de l'accueil reçoivent la page vers laquelle elles
 * menaient, un lien déjà choisi n'est jamais remplacé ; le retour arrière retire les blocs
 * libres et les colonnes.
 */
class SiteContentLayoutMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): object
    {
        return require database_path('migrations/2026_12_28_000008_add_layout_columns_to_site_contents.php');
    }

    public function test_existing_sections_get_their_page_and_the_doors_keep_their_links(): void
    {
        Cache::flush();
        $this->seed(SiteContentSeeder::class);
        SiteContent::createBlock('home', null, ['fr' => 'Bloc à retirer']);

        // État d'avant : cartes sans lien (sauf une, déjà choisie), positions « à plat ».
        $piliers = SiteContent::where('key', 'piliers')->firstOrFail();
        $data = $piliers->data;
        foreach ($data['cards'] as $i => $card) {
            unset($data['cards'][$i]['link'], $data['cards'][$i]['link_label']);
        }
        $data['cards'][2]['link'] = 'contact';
        $piliers->update(['data' => $data]);

        $migration = $this->migration();
        $migration->down();

        $this->assertFalse(Schema::hasColumn('site_contents', 'is_visible'));
        $this->assertFalse(SiteContent::query()->where('key', 'like', 'bloc-%')->exists());

        $migration->up();

        $rows = SiteContent::query()->get()->keyBy('key');
        $this->assertSame('home', $rows['hero']->page);
        $this->assertSame('placali', $rows['placali']->page);
        $this->assertSame('general', $rows['pied']->page);
        $this->assertSame(SiteContent::KIND_SECTION, $rows['mission']->kind);
        $this->assertTrue($rows['mission']->is_visible);
        $this->assertSame(10, $rows['hero']->position);
        $this->assertLessThan($rows['cta']->position, $rows['communaute']->position);

        $cards = $rows['piliers']->data['cards'];
        $this->assertSame('formations.index', $cards[0]['link']);
        $this->assertSame(__('site.pillar_links.formations', [], 'fr'), $cards[0]['link_label']['fr']);
        $this->assertSame(__('site.pillar_links.formations', [], 'en'), $cards[0]['link_label']['en']);
        $this->assertSame('products.index', $cards[1]['link']);
        $this->assertSame('contact', $cards[2]['link']); // déjà choisi : gardé
        $this->assertArrayNotHasKey('link_label', $cards[2]);
        $this->assertSame('placali.show', $cards[3]['link']);

        // Le site garde son ordre et ses liens.
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertLessThan(strpos($html, 'id="mission"'), strpos($html, 'id="piliers"'));
        $this->assertStringContainsString('href="'.route('formations.index').'" class="go"', $html);
        $this->assertStringContainsString('href="'.route('contact').'" class="go"', $html);
    }
}
