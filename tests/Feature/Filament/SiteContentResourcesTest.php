<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Awards\Pages\ManageAwards;
use App\Filament\Resources\Partners\Pages\ManagePartners;
use App\Filament\Resources\SiteContents\Pages\EditSiteContent;
use App\Filament\Resources\SiteContents\Pages\ListSiteContents;
use App\Filament\Resources\SiteContents\SiteContentResource;
use App\Filament\Resources\Testimonials\Pages\ManageTestimonials;
use App\Models\Partner;
use App\Models\SiteContent;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\SiteContentSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * « Contenu du site » dans Filament : la liste (onglets, « Affiché », ordre de l'accueil, blocs
 * ajoutés), les sections CMS bilingues, les listes d'éléments, les images, et les
 * témoignages/distinctions/partenaires.
 */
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

    private function list(string $tab = 'home')
    {
        return Livewire::actingAs($this->admin)->test(ListSiteContents::class)->set('activeTab', $tab);
    }

    /** Ordre d'apparition de plusieurs repères dans une page. */
    private function assertInOrder(string $html, array $needles): void
    {
        $positions = array_map(function (string $needle) use ($html) {
            $pos = strpos($html, $needle);
            $this->assertNotFalse($pos, "Absent de la page : $needle");

            return $pos;
        }, $needles);

        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions, 'Ordre inattendu : '.implode(' → ', $needles));
    }

    public function test_the_content_list_and_every_editor_open(): void
    {
        $this->actingAs($this->admin)->get(SiteContentResource::getUrl())
            ->assertOk()
            ->assertSee('Contenu du site')
            ->assertSee('Bandeau principal (hero)')
            ->assertSee('Ajouter un bloc')
            ->assertDontSee('Contenu Du Site')
            // « Modifier » mène à l'adresse lisible du bloc (pas à son numéro).
            ->assertSee('href="'.url('/admin/contenu/hero').'"', false)
            ->assertDontSee('href="'.url('/admin/contenu/'.$this->section('hero')->getKey()).'"', false);

        foreach (SiteContent::pluck('key') as $key) {
            $this->actingAs($this->admin)->get(SiteContentResource::getUrl('edit', ['record' => $key]))->assertOk();
        }
    }

    public function test_the_menu_has_a_single_entry_for_the_site_content(): void
    {
        $html = $this->actingAs($this->admin)->get(route('filament.admin.pages.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('Pages &amp; blocs', $html);
        $this->assertStringContainsString(e(SiteContentResource::getUrl()), $html);
        // Plus une entrée de menu par section ni les anciens groupes.
        foreach (['Contenu du site · Accueil', 'Contenu du site · Pages', 'Contenu du site · Général', 'Contenu du site · Listes'] as $group) {
            $this->assertStringNotContainsString(e($group), $html);
        }
        $this->assertStringNotContainsString(e(SiteContentResource::getUrl('edit', ['record' => 'pied'])), $html);
        // Les listes (témoignages, partenaires…) sont rangées dans le même groupe.
        $this->assertStringContainsString('Témoignages', $html);
    }

    public function test_the_list_has_three_tabs_home_pages_and_settings(): void
    {
        $home = SiteContent::where('page', 'home')->orderBy('position')->get();

        $this->list('home')
            ->assertCanSeeTableRecords($home, inOrder: true)
            ->assertCanNotSeeTableRecords([$this->section('pied'), $this->section('placali')]);

        $this->list('pages')
            ->assertCanSeeTableRecords([$this->section('formations_page'), $this->section('placali'), $this->section('legal')])
            ->assertCanNotSeeTableRecords([$this->section('hero'), $this->section('seo')]);

        $this->list('general')
            ->assertCanSeeTableRecords([$this->section('seo'), $this->section('entete'), $this->section('pied'), $this->section('erreurs')])
            ->assertCanNotSeeTableRecords([$this->section('hero')]);
    }

    public function test_hiding_a_block_removes_it_from_the_site_without_losing_it(): void
    {
        $this->get('/')->assertSee('id="piliers"', false); // remplit le cache
        $piliers = $this->section('piliers');

        $this->list()->call('updateTableColumnState', 'is_visible', (string) $piliers->getKey(), false);

        $this->assertFalse($piliers->fresh()->is_visible);
        $this->assertNotEmpty($piliers->fresh()->data['cards']);
        $this->get('/')->assertOk()->assertDontSee('id="piliers"', false)->assertSee('id="mission"', false);

        $this->list()->call('updateTableColumnState', 'is_visible', (string) $piliers->getKey(), true);
        $this->get('/')->assertSee('id="piliers"', false);
    }

    public function test_a_page_banner_or_a_site_setting_can_never_be_hidden(): void
    {
        $hero = $this->section('hero');

        $this->list()->call('updateTableColumnState', 'is_visible', (string) $hero->getKey(), false);
        $this->assertTrue($hero->fresh()->is_visible);

        // Garde-fou du modèle, quel que soit le chemin d'écriture.
        $pied = $this->section('pied');
        $pied->is_visible = false;
        $pied->save();
        $this->assertTrue($pied->fresh()->is_visible);

        $this->get('/')->assertSee('class="hero"', false);
    }

    public function test_hiding_the_distinctions_hides_them_on_the_founder_page(): void
    {
        $this->get(route('fondateur.show'))->assertSee('id="distinctions"', false);

        $distinctions = $this->section('distinctions');
        $distinctions->is_visible = false;
        $distinctions->save();

        $this->get(route('fondateur.show'))->assertOk()->assertDontSee('id="distinctions"', false)->assertDontSee('href="#distinctions"', false);
    }

    public function test_reordering_the_home_list_reorders_the_home_page(): void
    {
        $this->get('/')->assertOk(); // remplit le cache
        $ids = fn (array $keys) => array_map(fn (string $key) => (string) $this->section($key)->getKey(), $keys);

        // Le bandeau principal est glissé en dernier : il revient quand même en tête.
        $this->list('home')->call('reorderTable', $ids([
            'mission', 'piliers', 'bandeau', 'chiffres', 'formations_section', 'communaute', 'producteurs_section', 'cta', 'hero',
        ]));

        $this->assertSame(10, $this->section('hero')->position);
        $this->assertLessThan($this->section('piliers')->position, $this->section('mission')->position);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertInOrder($html, ['class="hero"', 'id="mission"', 'id="piliers"', 'id="communaute"', 'id="marche"', 'id="rejoindre"']);
    }

    public function test_the_list_can_only_be_reordered_on_the_home_tab(): void
    {
        $this->assertTrue($this->list('home')->instance()->getTable()->isReorderable());
        $this->assertFalse($this->list('pages')->instance()->getTable()->isReorderable());
        $this->assertFalse($this->list('general')->instance()->getTable()->isReorderable());
    }

    public function test_adding_a_block_to_the_home_page_places_it_before_the_final_call_to_action(): void
    {
        $this->list('home')
            ->callAction('addBlock', data: ['page' => 'home', 'title' => 'Nos engagements'])
            ->assertHasNoActionErrors();

        $block = SiteContent::where('kind', SiteContent::KIND_BLOCK)->sole();
        $this->assertStringStartsWith('bloc-', $block->key);
        $this->assertSame('home', $block->page);
        $this->assertNull($block->placement);
        $this->assertTrue($block->is_visible);
        $this->assertLessThan($this->section('cta')->position, $block->position);
        $this->assertGreaterThan($this->section('communaute')->position, $block->position);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertInOrder($html, ['id="communaute"', 'id="'.$block->key.'"', 'Nos engagements', 'id="rejoindre"']);

        // Il apparaît dans la liste, et on peut l'ouvrir.
        $this->list('home')->assertCanSeeTableRecords([$block]);
        $this->actingAs($this->admin)->get(SiteContentResource::getUrl('edit', ['record' => $block]))
            ->assertOk()->assertSee('Bloc : Nos engagements');
    }

    public function test_a_free_block_shows_its_text_photo_and_button_on_its_page(): void
    {
        $block = SiteContent::createBlock('formations', 'top', ['fr' => 'Bloc des formations']);

        Livewire::actingAs($this->admin)->test(EditSiteContent::class, ['record' => $block->key])
            ->fillForm([
                'data.eyebrow.fr' => 'Nouveau',
                'data.text.fr' => '<p>Bonjour <strong>apprenants</strong></p><script>alert(1)</script>',
                'data.image.src' => [UploadedFile::fake()->image('bloc.jpg')],
                'data.image.alt' => 'Une photo du bloc',
                'data.style' => 'dark',
                'data.image_side' => 'left',
                'data.button.fr' => 'Écrivez-nous',
                'data.button_link' => 'contact',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $data = $block->fresh()->data;
        $this->assertStringNotContainsString('<script', $data['text']['fr']);
        $this->assertStringStartsWith('storage/site-content/', $data['image']['src']);

        $html = $this->get(route('formations.index'))->assertOk()->getContent();
        $section = substr($html, (int) strpos($html, 'id="'.$block->key.'"'));
        $this->assertStringContainsString('Bloc des formations', $section);
        $this->assertStringContainsString('<strong>apprenants</strong>', $section);
        $this->assertStringNotContainsString('alert(1)', $html);
        $this->assertStringContainsString('href="'.route('contact').'"', $section);
        $this->assertStringContainsString('Une photo du bloc', $section);
        $this->assertStringContainsString('is-dark', substr($html, (int) strpos($html, '<section', (int) strpos($html, 'page-hero') + 20), 300));
        // « Juste sous le bandeau » : avant le catalogue de la page.
        $this->assertInOrder($html, ['class="page-hero', 'id="'.$block->key.'"', 'id="catalogue"']);
    }

    public function test_a_block_button_only_accepts_a_page_of_the_site_or_a_web_address(): void
    {
        $block = SiteContent::createBlock('contact', 'bottom', ['fr' => 'Bloc']);
        $edit = fn () => Livewire::actingAs($this->admin)->test(EditSiteContent::class, ['record' => $block->key]);

        $edit()->fillForm(['data.button.fr' => 'Cliquer', 'data.button_link' => 'other', 'data.button_url' => 'javascript:alert(1)'])
            ->call('save')->assertHasFormErrors(['data.button_url' => 'regex']);
        $edit()->fillForm(['data.button.fr' => 'Cliquer', 'data.button_link' => 'other', 'data.button_url' => '//autre-site.example'])
            ->call('save')->assertHasFormErrors(['data.button_url' => 'regex']);
        $edit()->fillForm(['data.button.fr' => 'Cliquer', 'data.button_link' => 'not-a-route'])
            ->call('save')->assertHasFormErrors(['data.button_link']);

        $edit()->fillForm(['data.button.fr' => 'Cliquer', 'data.button_link' => 'other', 'data.button_url' => 'https://exemple.ci/agenda'])
            ->call('save')->assertHasNoFormErrors();
        $this->get(route('contact'))->assertSee('href="https://exemple.ci/agenda"', false);

        $this->assertNull(SiteContent::linkUrl('other', 'javascript:alert(1)'));
        $this->assertNull(SiteContent::linkUrl('other', '//autre-site.example'));
        $this->assertNull(SiteContent::linkUrl('not-a-route'));
        $this->assertSame('/formations', SiteContent::linkUrl('other', '/formations'));
        $this->assertSame(route('placali.show'), SiteContent::linkUrl('placali.show'));
    }

    public function test_a_free_block_can_be_hidden_moved_to_another_page_and_deleted(): void
    {
        $block = SiteContent::createBlock('home', null, ['fr' => 'Bloc baladeur']);
        $this->get('/')->assertSee('Bloc baladeur');

        $edit = fn () => Livewire::actingAs($this->admin)->test(EditSiteContent::class, ['record' => $block->key]);

        $edit()->fillForm(['is_visible' => false])->call('save')->assertHasNoFormErrors();
        $this->get('/')->assertDontSee('Bloc baladeur');

        $edit()->fillForm(['is_visible' => true, 'page' => 'contact', 'placement' => 'bottom'])->call('save')->assertHasNoFormErrors();
        $block->refresh();
        $this->assertSame('contact', $block->page);
        $this->assertSame('bottom', $block->placement);
        $this->get('/')->assertDontSee('Bloc baladeur');
        $this->get(route('contact'))->assertSee('Bloc baladeur');
        // L'accueil est renuméroté sans trou.
        $this->assertSame(range(10, 90, 10), SiteContent::where('page', 'home')->orderBy('position')->pluck('position')->all());

        Storage::disk('public')->put('site-content/bloc.jpg', 'x');
        $block->update(['data' => array_replace($block->data, ['image' => ['src' => 'storage/site-content/bloc.jpg', 'alt' => '']])]);

        $this->list('pages')->callTableAction('delete', $block);

        $this->assertModelMissing($block);
        Storage::disk('public')->assertMissing('site-content/bloc.jpg');
        $this->get(route('contact'))->assertDontSee('Bloc baladeur');
    }

    public function test_only_free_blocks_can_be_deleted(): void
    {
        $block = SiteContent::createBlock('placali', 'bottom', ['fr' => 'Bloc']);

        $this->list('pages')
            ->assertTableActionVisible('delete', $block)
            ->assertTableActionHidden('delete', $this->section('placali'));

        $this->assertFalse(SiteContentResource::canDelete($this->section('placali')));
    }

    public function test_items_of_a_list_can_be_added_hidden_and_reordered(): void
    {
        $undo = Repeater::fake();

        $this->edit('chiffres')
            ->fillForm(['data.items' => [
                ['value' => ['fr' => '9 000', 'en' => ''], 'label' => ['fr' => 'Producteurs', 'en' => 'Farmers'], 'visible' => true],
                ['value' => ['fr' => '777', 'en' => ''], 'label' => ['fr' => 'Chiffre masqué', 'en' => ''], 'visible' => false],
                ['value' => ['fr' => '12', 'en' => ''], 'label' => ['fr' => 'Régions', 'en' => ''], 'visible' => true],
                ['value' => ['fr' => '5', 'en' => ''], 'label' => ['fr' => 'Formations', 'en' => ''], 'visible' => true],
                ['value' => ['fr' => '3', 'en' => ''], 'label' => ['fr' => 'Pays', 'en' => ''], 'visible' => true],
            ]])
            ->call('save')
            ->assertHasNoFormErrors();

        $undo();

        $items = $this->section('chiffres')->data['items'];
        $this->assertCount(5, $items);
        $this->assertFalse($items[1]['visible']);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('Chiffre masqué', $html);
        $this->assertInOrder($html, ['Producteurs', 'Régions', 'Formations</span>', 'Pays']);
        $this->withCookie('locale', 'en')->get('/')->assertSee('Farmers');
    }

    public function test_a_list_cannot_exceed_its_maximum(): void
    {
        $undo = Repeater::fake();
        $item = ['value' => ['fr' => '1', 'en' => ''], 'label' => ['fr' => 'x', 'en' => ''], 'visible' => true];

        $this->edit('chiffres')->fillForm(['data.items' => array_fill(0, 7, $item)])->call('save')
            ->assertHasFormErrors(['data.items' => 'max']);

        $undo();
    }

    public function test_list_fields_are_edited_one_line_per_entry_with_their_translation(): void
    {
        $undo = Repeater::fake();
        $items = $this->section('bandeau')->data['items'];

        $this->edit('bandeau')
            ->assertFormSet(['data.items' => array_map(fn ($fr, $i) => ['fr' => $fr, 'en' => (string) ($items['en'][$i] ?? '')], $items['fr'], array_keys($items['fr']))])
            ->fillForm(['data.items' => [
                ['fr' => 'Prix A', 'en' => 'Award A'],
                ['fr' => '  Prix B  ', 'en' => ''],
                ['fr' => '', 'en' => ''],
            ]])
            ->call('save')
            ->assertHasNoFormErrors();

        $undo();

        $this->assertSame(['fr' => ['Prix A', 'Prix B'], 'en' => ['Award A', '']], $this->section('bandeau')->data['items']);
        $this->get('/')->assertSee('Prix A')->assertSee('Prix B');
        // Une ligne non traduite reprend le français, ligne par ligne.
        $this->withCookie('locale', 'en')->get('/')->assertSee('Award A')->assertSee('Prix B')->assertDontSee('Prix A');
    }

    public function test_each_door_of_the_home_page_leads_to_the_page_chosen_for_it(): void
    {
        $cards = $this->section('piliers')->data['cards'];
        $this->assertSame('formations.index', $cards[0]['link']);
        $this->assertSame('placali.show', $cards[3]['link']);

        $undo = Repeater::fake();
        $form = $this->edit('piliers')->instance()->form->getRawState()['data']['cards'];
        $form = array_values($form);
        $form[0]['link'] = 'contact';
        $form[0]['link_label'] = ['fr' => 'Écrivez-nous →', 'en' => ''];
        $form[] = ['title' => ['fr' => 'Les événements', 'en' => ''], 'text' => ['fr' => 'Rencontres et salons.', 'en' => ''], 'image' => ['src' => null, 'alt' => ''], 'link' => 'events.index', 'link_label' => ['fr' => 'Voir l\'agenda →', 'en' => ''], 'visible' => true];

        $this->edit('piliers')->fillForm(['data.cards' => $form])->call('save')->assertHasNoFormErrors();
        $undo();

        $html = $this->get('/')->assertOk()->getContent();
        $doors = substr($html, (int) strpos($html, 'id="piliers"'), (int) strpos($html, 'id="mission"') - (int) strpos($html, 'id="piliers"'));
        $this->assertStringContainsString('href="'.route('contact').'" class="go">Écrivez-nous →', $doors);
        $this->assertStringContainsString('Les événements', $doors);
        $this->assertStringContainsString('href="'.route('events.index').'" class="go">Voir l&#039;agenda →', $doors);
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

    public function test_saving_a_section_untouched_keeps_its_items_and_images(): void
    {
        $cards = $this->section('piliers')->data['cards'];

        $this->edit('piliers')->call('save')->assertHasNoFormErrors();

        $saved = $this->section('piliers')->data['cards'];
        $this->assertCount(count($cards), $saved);
        $this->assertSame($cards[0]['title']['fr'], $saved[0]['title']['fr']);
        $this->assertSame($cards[0]['link'], $saved[0]['link']);
        $this->assertTrue($saved[0]['visible']);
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
