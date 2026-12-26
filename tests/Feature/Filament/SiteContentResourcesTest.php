<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Awards\Pages\ManageAwards;
use App\Filament\Resources\Partners\Pages\ManagePartners;
use App\Filament\Resources\SiteContents\Pages\EditSiteContent;
use App\Filament\Resources\SiteContents\SiteContentResource;
use App\Filament\Resources\Testimonials\Pages\ManageTestimonials;
use App\Models\Partner;
use App\Models\SiteContent;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\SiteContentSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** « Contenu du site » dans Filament : sections CMS bilingues, images, témoignages/distinctions/partenaires. */
class SiteContentResourcesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('public');
        $this->seed(SiteContentSeeder::class);
        $this->admin = User::factory()->admin()->create();
    }

    private function section(string $key): SiteContent
    {
        return SiteContent::where('key', $key)->firstOrFail();
    }

    private function edit(string $key)
    {
        return Livewire::actingAs($this->admin)->test(EditSiteContent::class, ['record' => $key]);
    }

    public function test_the_section_list_and_every_section_editor_open(): void
    {
        $this->actingAs($this->admin)->get(SiteContentResource::getUrl())
            ->assertOk()->assertSee('Accueil — bandeau principal')->assertSee('Pied de page');

        foreach (SiteContent::pluck('key') as $key) {
            $this->actingAs($this->admin)->get(SiteContentResource::getUrl('edit', ['record' => $key]))->assertOk();
        }
    }

    public function test_every_section_has_its_own_menu_entry(): void
    {
        $html = $this->actingAs($this->admin)->get(route('filament.admin.pages.dashboard'))->assertOk()->getContent();

        foreach (['Contenu du site · Accueil', 'Contenu du site · Pages', 'Contenu du site · Général', 'Contenu du site · Listes'] as $group) {
            $this->assertStringContainsString(e($group), $html);
        }

        foreach (SiteContentResource::sections() as $key => $section) {
            $this->assertStringContainsString(e($section['nav']['label']), $html, "Entrée de menu manquante : $key");
            $this->assertStringContainsString(e(SiteContentResource::getUrl('edit', ['record' => $key])), $html);
        }

        // L'ancienne entrée unique vers la liste a disparu (la liste reste joignable).
        $this->assertStringNotContainsString('Textes &amp; images du site', $html);
    }

    public function test_only_the_open_section_is_highlighted_in_the_menu(): void
    {
        $html = $this->actingAs($this->admin)->get(SiteContentResource::getUrl('edit', ['record' => 'pied']))
            ->assertOk()
            ->assertSee('Voir sur le site')
            ->getContent();

        $isActive = fn (string $key): bool => (bool) preg_match(
            '#href="'.preg_quote(SiteContentResource::getUrl('edit', ['record' => $key]), '#').'"\s*aria-current="page"#',
            $html,
        );

        $this->assertTrue($isActive('pied'));
        $this->assertFalse($isActive('hero'));
        $this->assertFalse($isActive('seo'));
    }

    public function test_a_section_missing_from_the_database_has_no_menu_entry(): void
    {
        $this->section('legal')->delete();

        $keys = collect(SiteContentResource::getNavigationItems())->map->getKey();

        $this->assertNotContains('site-content.legal', $keys);
        $this->assertContains('site-content.pied', $keys);
    }

    public function test_view_on_site_points_to_the_page_showing_the_section(): void
    {
        $this->assertSame(route('home').'#mission', SiteContentResource::previewUrlFor($this->section('mission')));
        $this->assertSame(route('events.index'), SiteContentResource::previewUrlFor($this->section('evenements_section')));
        $this->assertSame(route('legal.notice'), SiteContentResource::previewUrlFor($this->section('legal')));
        $this->assertSame(route('formations.index'), SiteContentResource::previewUrlFor($this->section('formations_page')));
        $this->assertSame(route('communaute.show'), SiteContentResource::previewUrlFor($this->section('communaute_page')));
        $this->assertSame(route('contact'), SiteContentResource::previewUrlFor($this->section('contact')));
        // Une page d'erreur n'a pas d'adresse : pas de bouton « Voir sur le site ».
        $this->assertNull(SiteContentResource::previewUrlFor($this->section('erreurs')));
        $this->actingAs($this->admin)->get(SiteContentResource::getUrl('edit', ['record' => 'erreurs']))
            ->assertOk()->assertSee('Page introuvable (404)')->assertDontSee('Voir sur le site');
    }

    public function test_learners_cannot_open_the_cms(): void
    {
        $this->actingAs(User::factory()->create())->get(SiteContentResource::getUrl())->assertForbidden();
    }

    public function test_editing_a_section_updates_the_public_site_through_the_cache(): void
    {
        $this->get('/')->assertOk(); // remplit le cache « forever »

        $this->edit('hero')
            ->fillForm([
                'data.eyebrow.fr' => 'Sur-titre modifié',
                'data.title_html.fr' => 'Le manioc, <em>test</em>.',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $data = $this->section('hero')->data;
        $this->assertSame('Sur-titre modifié', $data['eyebrow']['fr']);
        // Les autres champs de la section sont conservés.
        $this->assertNotEmpty($data['text']['fr']);

        $this->get('/')->assertSee('Sur-titre modifié')->assertSee('Le manioc, <em>test</em>.', false);
    }

    public function test_english_is_optional_and_falls_back_to_french(): void
    {
        $this->edit('hero')->fillForm(['data.eyebrow.fr' => 'Royaume du manioc', 'data.eyebrow.en' => 'Cassava kingdom'])->call('save');
        $this->edit('mission')->fillForm(['data.title.fr' => 'Titre en français seulement', 'data.title.en' => ''])->call('save');

        $this->withCookie('locale', 'en')->get('/')->assertSee('Cassava kingdom')->assertSee('Titre en français seulement');
    }

    public function test_list_fields_are_edited_one_entry_per_line(): void
    {
        $this->edit('bandeau')
            ->assertFormSet(['data.items.fr' => implode("\n", $this->section('bandeau')->data['items']['fr'])])
            ->fillForm(['data.items.fr' => "Prix A\nPrix B\n\n  Prix C  "])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['Prix A', 'Prix B', 'Prix C'], $this->section('bandeau')->data['items']['fr']);
    }

    public function test_html_is_sanitized_before_storage(): void
    {
        $this->edit('hero')
            ->fillForm(['data.title_html.fr' => 'Bonjour<script>alert(1)</script> <em>royaume</em>'])
            ->call('save')
            ->assertHasNoFormErrors();

        $html = $this->section('hero')->data['title_html']['fr'];
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringContainsString('<em>royaume</em>', $html);
    }

    public function test_uploading_an_image_stores_it_with_the_public_prefix_and_deletes_the_replaced_one(): void
    {
        Storage::disk('public')->put('site-content/old.jpg', 'x');
        $hero = $this->section('hero');
        $hero->update(['data' => array_replace($hero->data, ['image' => ['src' => 'storage/site-content/old.jpg', 'alt' => 'Ancienne']])]);

        $this->edit('hero')
            ->assertFormSet(['data.image.alt' => 'Ancienne'])
            ->fillForm(['data.image.src' => [UploadedFile::fake()->image('champ.jpg')], 'data.image.alt' => 'Un champ de manioc'])
            ->call('save')
            ->assertHasNoFormErrors();

        $image = $this->section('hero')->data['image'];
        $this->assertStringStartsWith('storage/site-content/', $image['src']);
        $this->assertSame('Un champ de manioc', $image['alt']);
        Storage::disk('public')->assertExists(str_replace('storage/', '', $image['src']));
        Storage::disk('public')->assertMissing('site-content/old.jpg');
    }

    public function test_a_bundled_photo_is_kept_when_the_section_is_saved_untouched(): void
    {
        $src = $this->section('mission')->data['image']['src'];
        $this->assertStringStartsWith('img/', $src);

        $this->edit('mission')->call('save')->assertHasNoFormErrors();

        $saved = $this->section('mission')->data['image']['src'];
        $this->assertStringStartsWith('storage/site-content/', $saved);
        Storage::disk('public')->assertExists(str_replace('storage/', '', $saved));
    }

    public function test_fixed_repeaters_keep_their_items_and_images(): void
    {
        $cards = $this->section('piliers')->data['cards'];

        $this->edit('piliers')->call('save')->assertHasNoFormErrors();

        $saved = $this->section('piliers')->data['cards'];
        $this->assertCount(count($cards), $saved);
        $this->assertSame($cards[0]['title']['fr'], $saved[0]['title']['fr']);
        $this->assertNotEmpty($saved[0]['image']['src']);
    }

    public function test_legal_pages_use_a_rich_editor_and_accept_long_texts(): void
    {
        $long = '<p>'.str_repeat('Article premier. ', 200).'</p>';

        $this->edit('legal')
            ->fillForm(['data.mentions_legales.fr' => $long])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertStringContainsString('Article premier.', $this->section('legal')->data['mentions_legales']['fr']);
        $this->get(route('legal.notice'))->assertSee('Article premier.');
    }

    public function test_testimonials_awards_and_partners_are_managed_in_their_own_screens(): void
    {
        Livewire::actingAs($this->admin)->test(ManageTestimonials::class)
            ->callAction('create', ['quote' => 'Grâce à la formation, je vends mieux.', 'author_name' => 'Awa K.', 'author_role' => 'Productrice', 'is_published' => true])
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('testimonials', ['author_name' => 'Awa K.']);

        Livewire::actingAs($this->admin)->test(ManageAwards::class)
            ->callAction('create', ['year' => '2026', 'title' => 'Prix de l\'innovation agricole', 'is_published' => true])
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('awards', ['title' => 'Prix de l\'innovation agricole']);

        Livewire::actingAs($this->admin)->test(ManagePartners::class)
            ->callAction('create', ['name' => 'Coopérative du Sud', 'logo_path' => [UploadedFile::fake()->image('logo.png')], 'is_published' => true])
            ->assertHasNoFormErrors();
        $partner = Partner::where('name', 'Coopérative du Sud')->firstOrFail();
        Storage::disk('public')->assertExists($partner->logo_path);

        Livewire::actingAs($this->admin)->test(ManagePartners::class)
            ->callAction(TestAction::make('delete')->table($partner));
        $this->assertModelMissing($partner);
        Storage::disk('public')->assertMissing($partner->logo_path);
    }

    public function test_new_testimonials_go_to_the_end_of_the_list(): void
    {
        Testimonial::create(['quote' => 'A', 'author_name' => 'A', 'position' => 70]);

        Livewire::actingAs($this->admin)->test(ManageTestimonials::class)
            ->callAction('create', ['quote' => 'B', 'author_name' => 'B']);

        $this->assertSame(Testimonial::where('author_name', '!=', 'B')->max('position') + 1, Testimonial::where('author_name', 'B')->value('position'));
    }
}
