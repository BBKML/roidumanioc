<?php

namespace Tests\Feature;

use App\Filament\Resources\SiteContents\SiteContentResource;
use App\Models\SiteContent;
use App\Models\User;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Chaque page du site ouvre sur un bandeau dont TOUS les textes (sur-titre, titre, texte,
 * boutons) se modifient dans Contenu du site · Pages — rien n'est figé dans les vues. Les
 * fiches (formation, produit, producteur) prennent le leur dans l'élément lui-même.
 */
class PageHeroContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->seed(SiteContentSeeder::class);

        Route::middleware('web')->get('/_tests/expiree', fn () => abort(419));
        Route::middleware('web')->get('/_tests/trop-de-tentatives', fn () => abort(429));
    }

    /** Écrit comme le back-office : par l'instance, pour invalider le cache du site public. */
    private function setText(string $key, string $field, string $fr, string $en = ''): void
    {
        $row = SiteContent::where('key', $key)->firstOrFail();
        $data = $row->data;
        $data[$field] = ['fr' => $fr, 'en' => $en];
        $row->data = $data;
        $row->save();
    }

    /** @return array<string, array{string, string, string}> section, champ, adresse */
    public static function heroFields(): array
    {
        return [
            'Formations — sur-titre' => ['formations_page', 'eyebrow', '/formations'],
            'Formations — titre' => ['formations_page', 'title', '/formations'],
            'Formations — texte' => ['formations_page', 'lead', '/formations'],
            'Formations — bouton 1' => ['formations_page', 'button1', '/formations'],
            'Formations — bouton 2' => ['formations_page', 'button2', '/formations'],
            'Produits — titre' => ['marche', 'products_title', '/produits'],
            'Producteurs — texte' => ['marche', 'producers_lead', '/producteurs'],
            'Besoins — titre' => ['marche', 'needs_title', '/besoins'],
            'Boutique officielle — titre' => ['marketplace_section', 'title', '/marketplace'],
            'Communauté — titre' => ['communaute_page', 'title', '/communaute'],
            'Communauté — texte' => ['communaute_page', 'lead', '/communaute'],
            'Communauté — bouton 1' => ['communaute_page', 'button1', '/communaute'],
            'Communauté — bouton 2' => ['communaute_page', 'button2', '/communaute'],
            'Communauté — titre des témoignages' => ['communaute_page', 'testimonials_title', '/communaute'],
            'Communauté — texte des témoignages' => ['communaute_page', 'testimonials_lead', '/communaute'],
            'Événements — sur-titre' => ['evenements_section', 'eyebrow', '/evenements'],
            'Événements — bouton 1' => ['evenements_section', 'button1', '/evenements'],
            'Événements — bouton 2' => ['evenements_section', 'button2', '/evenements'],
            'Placali — titre' => ['placali', 'title', '/placali'],
            'Placali — bouton' => ['placali', 'button', '/placali'],
            'Fondateur — nom' => ['fondateur', 'name', '/fondateur'],
            'Fondateur — bouton' => ['fondateur', 'button', '/fondateur'],
            'Contact — sur-titre' => ['contact', 'eyebrow', '/contact'],
            'Contact — titre' => ['contact', 'title', '/contact'],
            'Contact — texte' => ['contact', 'lead', '/contact'],
            'Mentions légales — titre' => ['legal', 'notice_title', '/mentions-legales'],
            'Mentions légales — texte court' => ['legal', 'notice_lead', '/mentions-legales'],
            'Confidentialité — titre' => ['legal', 'privacy_title', '/politique-de-confidentialite'],
            'Charte — titre' => ['legal', 'charter_title', '/charte-d-utilisation'],
            '404 — titre' => ['erreurs', 'not_found_title', '/cette-page-n-existe-pas'],
            '404 — texte' => ['erreurs', 'not_found_lead', '/cette-page-n-existe-pas'],
            '419 — titre' => ['erreurs', 'expired_title', '/_tests/expiree'],
            '429 — titre' => ['erreurs', 'too_many_title', '/_tests/trop-de-tentatives'],
        ];
    }

    #[DataProvider('heroFields')]
    public function test_each_page_hero_text_is_edited_in_the_back_office(string $key, string $field, string $url): void
    {
        $text = 'Texte du back-office '.$key.' '.$field;
        $this->setText($key, $field, $text);

        $response = $this->get($url);

        $this->assertContains($response->status(), [200, 404, 419, 429]);
        $html = $response->getContent();
        $hero = substr($html, (int) strpos($html, '<section class="page-hero'));
        $this->assertStringContainsString(e($text), $html, "Texte absent de $url");
        // Le texte modifié est bien dans le bandeau (ou juste après pour les témoignages).
        $this->assertStringContainsString(e($text), $hero);
    }

    public function test_every_public_page_has_a_back_office_entry_for_its_hero(): void
    {
        $sections = SiteContentResource::sections();
        $pagesTab = SiteContentResource::TABS['pages']['pages'];

        foreach (['formations_page', 'marche', 'marketplace_section', 'communaute_page', 'evenements_section', 'placali', 'fondateur', 'contact', 'legal'] as $key) {
            $this->assertContains($sections[$key]['page'] ?? null, $pagesTab, "Section $key hors de l'onglet « Pages du site »");
        }
        // Les pages d'erreur n'ont pas d'adresse propre : elles valent pour tout le site.
        $this->assertSame('general', $sections['erreurs']['page']);
    }

    public function test_an_emptied_field_falls_back_to_the_default_text(): void
    {
        $this->setText('contact', 'title', '');
        $this->setText('formations_page', 'button1', '');
        $this->setText('erreurs', 'not_found_title', '');

        $this->get('/contact')->assertOk()->assertSee(__('site.contact.heading'));
        $this->get('/formations')->assertOk()->assertSee(__('site.pages.formations_catalogue_button'));
        $this->get('/cette-page-n-existe-pas')->assertNotFound()->assertSee(__('site.errors.not_found_title'));
    }

    public function test_hero_texts_coming_from_the_language_files_are_prefilled_in_both_languages(): void
    {
        $contact = SiteContent::where('key', 'contact')->firstOrFail()->data;

        $this->assertSame('Écrivez-nous', $contact['title']['fr']);
        $this->assertSame('Write to us', $contact['title']['en']);
        // Entités décodées : un champ CMS est affiché échappé, jamais comme du HTML.
        $this->assertStringNotContainsString('&nbsp;', $contact['lead']['fr']);

        $this->withCookie('locale', 'en')->get('/contact')->assertOk()->assertSee('Write to us');
        $this->withCookie('locale', 'en')->get('/formations')->assertOk()->assertSee('Browse the catalogue');
        $this->withCookie('locale', 'en')->get('/mentions-legales')->assertOk()->assertSee('Legal notice');
    }

    public function test_the_logged_in_member_still_sees_my_space_on_the_community_hero(): void
    {
        $this->setText('communaute_page', 'button1', 'Rejoignez-nous');

        $this->get('/communaute')->assertSee('Rejoignez-nous');
        $this->actingAs(User::factory()->create())
            ->get('/communaute')->assertDontSee('Rejoignez-nous')->assertSee(__('site.nav.my_space'));
    }

    public function test_the_home_sections_keep_only_their_own_titles(): void
    {
        $schema = SiteContentResource::sections();
        $fields = fn (string $key) => array_column($schema[$key]['fields'], 0);

        $this->assertNotContains('image', $fields('formations_section'));
        $this->assertSame(['eyebrow', 'title'], $fields('communaute'));
    }

    public function test_the_expired_and_too_many_attempts_pages_use_the_site_layout(): void
    {
        $this->get('/_tests/expiree')->assertStatus(419)
            ->assertSee('class="page-hero', false)
            ->assertSee(__('site.errors.back_previous'));
        $this->get('/_tests/trop-de-tentatives')->assertStatus(429)
            ->assertSee('class="page-hero', false);
    }
}
