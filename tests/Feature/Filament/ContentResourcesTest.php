<?php

namespace Tests\Feature\Filament;

use App\Enums\ListingStatus;
use App\Enums\PostStatus;
use App\Enums\RegistrationLeadStatus;
use App\Filament\Pages\PaymentSettings;
use App\Filament\Resources\Activities\ActivityResource;
use App\Filament\Resources\CommunityPosts\CommunityPostResource;
use App\Filament\Resources\CommunityPosts\Pages\ListCommunityPosts;
use App\Filament\Resources\CommunityPosts\Pages\ViewCommunityPost;
use App\Filament\Resources\CommunityPosts\RelationManagers\RepliesRelationManager;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\MarketplaceListings\MarketplaceListingResource;
use App\Filament\Resources\MarketplaceListings\Pages\ListMarketplaceListings;
use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Filament\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Filament\Resources\RegistrationForms\Pages\CreateRegistrationForm;
use App\Filament\Resources\RegistrationForms\Pages\EditRegistrationForm;
use App\Filament\Resources\RegistrationForms\Pages\ListRegistrationForms;
use App\Filament\Resources\RegistrationForms\RegistrationFormResource;
use App\Filament\Resources\RegistrationLeads\Pages\ListRegistrationLeads;
use App\Filament\Resources\RegistrationLeads\Pages\ViewRegistrationLead;
use App\Filament\Resources\RegistrationLeads\RegistrationLeadResource;
use App\Filament\Resources\ShopProducts\Pages\CreateShopProduct;
use App\Filament\Resources\ShopProducts\Pages\EditShopProduct;
use App\Filament\Resources\ShopProducts\Pages\ListShopProducts;
use App\Filament\Resources\ShopProducts\ShopProductResource;
use App\Models\CommunityPost;
use App\Models\CommunityReply;
use App\Models\Event;
use App\Models\MarketplaceListing;
use App\Models\NewsletterSubscriber;
use App\Models\PaymentSetting;
use App\Models\RegistrationForm;
use App\Models\RegistrationLead;
use App\Models\ShopProduct;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Écrans « contenu & campagnes » portés de l'ancien back-office vers Filament. */
class ContentResourcesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
    }

    private function campaign(array $extra = []): RegistrationForm
    {
        return RegistrationForm::create([
            'title' => 'Formation attiéké', 'slug' => 'formation-attieke', 'status' => 'publiee', ...$extra,
        ]);
    }

    public function test_every_screen_opens_for_the_admin_and_is_closed_to_learners(): void
    {
        $urls = [
            ShopProductResource::getUrl(), ShopProductResource::getUrl('create'), EventResource::getUrl(),
            EventResource::getUrl('create'), MarketplaceListingResource::getUrl(), CommunityPostResource::getUrl(),
            PaymentSettings::getUrl(), NewsletterSubscriberResource::getUrl(), ActivityResource::getUrl(),
            RegistrationLeadResource::getUrl(), RegistrationFormResource::getUrl(), RegistrationFormResource::getUrl('create'),
        ];

        foreach ($urls as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }

        $this->actingAs(User::factory()->create())->get(ShopProductResource::getUrl())->assertForbidden();
    }

    /* ---------------- Boutique ---------------- */

    public function test_a_shop_product_is_created_at_the_end_of_the_list_with_its_photo(): void
    {
        ShopProduct::create(['name' => 'Engrais', 'category' => 'Intrants', 'price' => 5000, 'stock' => 10, 'position' => 4]);

        Livewire::actingAs($this->admin)->test(CreateShopProduct::class)
            ->fillForm([
                'name' => 'Boutures améliorées', 'category' => 'Boutures', 'price' => 2500, 'stock' => 100,
                'is_active' => true, 'image_path' => [UploadedFile::fake()->image('boutures.jpg')],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = ShopProduct::where('name', 'Boutures améliorées')->firstOrFail();
        $this->assertSame(5, $product->position);
        Storage::disk('public')->assertExists($product->image_path);
    }

    public function test_replacing_or_deleting_a_product_photo_leaves_no_orphan_file(): void
    {
        Storage::disk('public')->put('shop-products/old.jpg', 'x');
        $product = ShopProduct::create(['name' => 'Gari', 'category' => 'Transformés', 'price' => 1000, 'stock' => 5, 'image_path' => 'shop-products/old.jpg', 'position' => 1]);

        Livewire::actingAs($this->admin)->test(EditShopProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['image_path' => [UploadedFile::fake()->image('new.jpg')]])
            ->call('save')
            ->assertHasNoFormErrors();

        Storage::disk('public')->assertMissing('shop-products/old.jpg');
        $new = $product->fresh()->image_path;
        Storage::disk('public')->assertExists($new);

        Livewire::actingAs($this->admin)->test(ListShopProducts::class)
            ->callAction(TestAction::make('delete')->table($product));

        $this->assertModelMissing($product);
        Storage::disk('public')->assertMissing($new);
    }

    public function test_a_seeded_product_photo_survives_the_first_save(): void
    {
        $product = ShopProduct::create(['name' => 'Attiéké', 'category' => 'Transformés', 'price' => 1500, 'stock' => 5, 'image_path' => 'img/attieke-marche.jpg', 'position' => 1]);

        Livewire::actingAs($this->admin)->test(EditShopProduct::class, ['record' => $product->getRouteKey()])
            ->call('save')->assertHasNoFormErrors();

        $path = $product->fresh()->image_path;
        $this->assertStringStartsWith('shop-products/seed-', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_a_product_can_be_hidden_from_the_shop(): void
    {
        $product = ShopProduct::create(['name' => 'Fongicide', 'category' => 'Intrants', 'price' => 3000, 'stock' => 2, 'is_active' => true, 'position' => 1]);

        Livewire::actingAs($this->admin)->test(ListShopProducts::class)
            ->callAction(TestAction::make('toggleActive')->table($product));

        $this->assertFalse($product->fresh()->is_active);
    }

    /* ---------------- Événements ---------------- */

    public function test_an_event_is_created(): void
    {
        Livewire::actingAs($this->admin)->test(CreateEvent::class)
            ->fillForm(['title' => 'Visite de la ferme pilote', 'type' => 'Visite terrain', 'status' => 'planifie', 'starts_at' => '2027-02-14', 'link' => 'https://exemple.ci/live'])
            ->call('create')
            ->assertHasNoFormErrors();

        $event = Event::where('title', 'Visite de la ferme pilote')->firstOrFail();
        $this->assertSame('2027-02-14', $event->starts_at->toDateString());

        Livewire::actingAs($this->admin)->test(CreateEvent::class)
            ->fillForm(['title' => 'Lien cassé', 'type' => 'Live', 'status' => 'planifie', 'link' => 'pas-une-url'])
            ->call('create')
            ->assertHasFormErrors(['link']);
    }

    /* ---------------- Marketplace ---------------- */

    public function test_listings_are_approved_rejected_or_unpublished(): void
    {
        $listing = MarketplaceListing::create(['type' => 'Récolte', 'title' => 'Manioc frais 2 t', 'location' => 'Daloa', 'price_label' => 'À convenir', 'seller_name' => 'Koffi', 'status' => 'en_attente']);
        $other = MarketplaceListing::create(['type' => 'Bouture', 'title' => 'Boutures', 'location' => 'Bouaké', 'price_label' => '50 F', 'seller_name' => 'Aya', 'status' => 'en_attente']);

        $this->assertSame('2', MarketplaceListingResource::getNavigationBadge());

        Livewire::actingAs($this->admin)->test(ListMarketplaceListings::class)
            ->assertCanSeeTableRecords([$listing, $other])
            ->callAction(TestAction::make('approve')->table($listing))
            ->callAction(TestAction::make('reject')->table($other));

        $this->assertSame(ListingStatus::Validee, $listing->fresh()->status);
        $this->assertSame(ListingStatus::Refuse, $other->fresh()->status);

        Livewire::actingAs($this->admin)->test(ListMarketplaceListings::class, ['activeTab' => 'validee'])
            ->callAction(TestAction::make('unpublish')->table($listing));
        $this->assertSame(ListingStatus::EnAttente, $listing->fresh()->status);
    }

    /* ---------------- Communauté ---------------- */

    public function test_community_posts_are_hidden_shown_and_deleted_with_their_replies(): void
    {
        $post = CommunityPost::create(['author_name' => 'Awa', 'body' => 'Quel engrais pour la bouture ?', 'status' => 'signale']);
        CommunityReply::create(['community_post_id' => $post->id, 'author_name' => 'Koffi', 'body' => 'Du compost.']);

        Livewire::actingAs($this->admin)->test(ListCommunityPosts::class)
            ->callAction(TestAction::make('hide')->table($post));
        $this->assertSame(PostStatus::Masque, $post->fresh()->status);

        Livewire::actingAs($this->admin)->test(ViewCommunityPost::class, ['record' => $post->getRouteKey()])
            ->assertSee('Quel engrais pour la bouture ?')
            ->callAction('show');
        $this->assertSame(PostStatus::Visible, $post->fresh()->status);

        Livewire::actingAs($this->admin)->test(ListCommunityPosts::class)
            ->callAction(TestAction::make('delete')->table($post));
        $this->assertModelMissing($post);
        $this->assertSame(0, CommunityReply::count());
    }

    public function test_deleting_a_reply_keeps_the_reply_counter_in_sync(): void
    {
        $post = CommunityPost::create(['author_name' => 'Awa', 'body' => 'Question', 'status' => 'visible', 'replies_count' => 2]);
        $a = CommunityReply::create(['community_post_id' => $post->id, 'author_name' => 'A', 'body' => 'Réponse A']);
        CommunityReply::create(['community_post_id' => $post->id, 'author_name' => 'B', 'body' => 'Réponse B']);

        Livewire::actingAs($this->admin)
            ->test(RepliesRelationManager::class, ['ownerRecord' => $post, 'pageClass' => ViewCommunityPost::class])
            ->assertSee('Réponse A')
            ->callAction(TestAction::make('delete')->table($a));

        $this->assertModelMissing($a);
        $this->assertSame(1, $post->fresh()->replies_count);
    }

    /* ---------------- Paramètres de paiement ---------------- */

    public function test_payment_settings_are_saved(): void
    {
        Livewire::actingAs($this->admin)->test(PaymentSettings::class)
            ->fillForm(['wave' => '0700000000', 'delivery_fee' => 1500, 'intl_link' => 'https://pay.exemple.ci', 'rib' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = PaymentSetting::current();
        $this->assertSame('0700000000', $settings->wave);
        $this->assertSame(1500, $settings->delivery_fee);
        $this->assertNull($settings->rib);

        Livewire::actingAs($this->admin)->test(PaymentSettings::class)
            ->assertFormSet(['wave' => '0700000000'])
            ->fillForm(['intl_link' => 'pas une url'])
            ->call('save')
            ->assertHasFormErrors(['intl_link']);
    }

    /* ---------------- Infolettre ---------------- */

    public function test_newsletter_subscribers_are_added_unsubscribed_and_exported(): void
    {
        NewsletterSubscriber::create(['email' => 'deja@exemple.ci', 'source' => 'footer']);

        Livewire::actingAs($this->admin)->test(ListNewsletterSubscribers::class)
            ->callAction('create', ['email' => 'Nouveau@Exemple.CI'])
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'nouveau@exemple.ci', 'source' => 'admin']);

        Livewire::actingAs($this->admin)->test(ListNewsletterSubscribers::class)
            ->callAction('create', ['email' => 'DEJA@exemple.ci'])
            ->assertHasFormErrors(['email']);

        $subscriber = NewsletterSubscriber::where('email', 'deja@exemple.ci')->first();
        Livewire::actingAs($this->admin)->test(ListNewsletterSubscribers::class)
            ->callAction(TestAction::make('unsubscribe')->table($subscriber));
        $this->assertFalse($subscriber->fresh()->isActive());

        $csv = $this->actingAs($this->admin)->get(route('admin.newsletter.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('nouveau@exemple.ci', $csv);
        $this->assertStringNotContainsString('deja@exemple.ci', $csv);
    }

    /* ---------------- Journal ---------------- */

    public function test_the_activity_log_lists_sensitive_actions(): void
    {
        activity('user')->performedOn($this->admin)->causedBy($this->admin)->withProperties(['attributes' => ['status' => 'suspendu']])->log('updated');

        $this->actingAs($this->admin)->get(ActivityResource::getUrl())
            ->assertOk()->assertSee('Modification')->assertSee('status → suspendu');
    }

    /* ---------------- Prospects ---------------- */

    public function test_a_lead_is_followed_up_from_new_to_enrolled(): void
    {
        $lead = RegistrationLead::create(['registration_form_id' => $this->campaign()->id, 'first_name' => 'Aya', 'last_name' => 'Koné', 'phone_1' => '0700000001']);

        $this->assertSame('1', RegistrationLeadResource::getNavigationBadge());

        Livewire::actingAs($this->admin)->test(ListRegistrationLeads::class)
            ->assertCanSeeTableRecords([$lead])
            ->callAction(TestAction::make('markContacted')->table($lead));
        $this->assertSame(RegistrationLeadStatus::Contacte, $lead->fresh()->status);
        $this->assertSame($this->admin->id, $lead->fresh()->handled_by);

        Livewire::actingAs($this->admin)->test(ViewRegistrationLead::class, ['record' => $lead->getRouteKey()])
            ->assertSee('Aya Koné')
            ->callAction('note', ['admin_note' => 'Rappeler lundi'])
            ->callAction('markEnrolled');

        $this->assertSame('Rappeler lundi', $lead->fresh()->admin_note);
        $this->assertSame(RegistrationLeadStatus::Inscrit, $lead->fresh()->status);
    }

    public function test_leads_are_imported_from_a_csv_file_into_a_campaign(): void
    {
        $form = $this->campaign();
        $csv = "nom;prenoms;telephone;email\nKouassi;Awa;0700000002;awa@exemple.ci\nKouassi;Awa;0700000002;awa@exemple.ci\n";

        Livewire::actingAs($this->admin)->test(ListRegistrationLeads::class)
            ->callAction('import', [
                'registration_form_id' => $form->id,
                'file' => UploadedFile::fake()->createWithContent('prospects.csv', $csv),
            ])
            ->assertHasNoFormErrors();

        $this->assertSame(1, $form->leads()->count());
        $this->assertDatabaseHas('registration_leads', ['first_name' => 'Awa', 'phone_1' => '0700000002']);
    }

    public function test_the_lead_export_follows_the_current_campaign(): void
    {
        $a = $this->campaign();
        $b = $this->campaign(['title' => 'Autre', 'slug' => 'autre']);
        RegistrationLead::create(['registration_form_id' => $a->id, 'first_name' => 'Aya', 'last_name' => 'A', 'phone_1' => '0700000003']);
        RegistrationLead::create(['registration_form_id' => $b->id, 'first_name' => 'Binta', 'last_name' => 'B', 'phone_1' => '0700000004']);

        $csv = $this->actingAs($this->admin)->get(route('admin.registration-leads.export', ['form' => $a->id, 'status' => 'tous']))
            ->assertOk()->streamedContent();

        $this->assertStringContainsString('Aya', $csv);
        $this->assertStringNotContainsString('Binta', $csv);
    }

    /* ---------------- Formulaires de campagne ---------------- */

    public function test_a_campaign_form_is_built_with_points_and_stored_as_text(): void
    {
        Repeater::fake();

        Livewire::actingAs($this->admin)->test(CreateRegistrationForm::class)
            ->fillForm([
                'title' => 'Atelier placali',
                'slug' => 'atelier-placali',
                'status' => 'brouillon',
                'program' => [
                    ['type' => 'heading', 'label' => '', 'text' => 'Jour 1'],
                    ['type' => 'text', 'label' => 'Matin', 'text' => ': rouissage'],
                    ['type' => 'text', 'label' => 'Bonus', 'text' => ', un kit offert'],
                ],
                'early_bird_deadline' => '2027-03-01 23:59',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $form = RegistrationForm::where('slug', 'atelier-placali')->firstOrFail();
        $this->assertSame("## Jour 1\n**Matin** : rouissage\n**Bonus**, un kit offert", $form->program);
        $this->assertSame('2027-03-01 23:59', $form->early_bird_deadline->format('Y-m-d H:i'));

        Livewire::actingAs($this->admin)->test(EditRegistrationForm::class, ['record' => $form->getRouteKey()])
            ->assertFormSet(['program' => [
                ['type' => 'heading', 'label' => '', 'text' => 'Jour 1'],
                ['type' => 'text', 'label' => 'Matin', 'text' => ': rouissage'],
                ['type' => 'text', 'label' => 'Bonus', 'text' => ', un kit offert'],
            ]]);
    }

    public function test_the_slug_is_unique_and_url_safe(): void
    {
        $this->campaign();

        Livewire::actingAs($this->admin)->test(CreateRegistrationForm::class)
            ->fillForm(['title' => 'Doublon', 'slug' => 'formation-attieke', 'status' => 'brouillon'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);

        Livewire::actingAs($this->admin)->test(CreateRegistrationForm::class)
            ->fillForm(['title' => 'Espaces', 'slug' => 'avec des espaces', 'status' => 'brouillon'])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    }

    public function test_the_preview_renders_the_public_template_without_saving(): void
    {
        $form = $this->campaign(['price_amount' => '150 000 FCFA']);

        $page = Livewire::actingAs($this->admin)->test(EditRegistrationForm::class, ['record' => $form->getRouteKey()])
            ->fillForm(['title' => 'Titre pas encore enregistré']);

        $html = $page->instance()->previewHtml();
        $this->assertStringContainsString('Titre pas encore enregistré', $html);
        $this->assertStringContainsString('150 000 FCFA', $html);
        $this->assertStringContainsString('ceci n\'envoie rien', $html);
        $this->assertSame('Formation attiéké', $form->fresh()->title);

        $page->mountAction('preview')->assertActionMounted('preview')
            ->assertMountedActionModalSeeHtml('srcdoc=');
    }

    public function test_a_form_with_leads_cannot_be_deleted_but_can_be_unpublished(): void
    {
        $form = $this->campaign();
        RegistrationLead::create(['registration_form_id' => $form->id, 'first_name' => 'Aya', 'last_name' => 'K', 'phone_1' => '0700000005']);
        $empty = $this->campaign(['title' => 'Vide', 'slug' => 'vide']);

        Livewire::actingAs($this->admin)->test(ListRegistrationForms::class)
            ->assertActionDisabled(TestAction::make('delete')->table($form))
            ->callAction(TestAction::make('togglePublish')->table($form))
            ->callAction(TestAction::make('delete')->table($empty));

        $this->assertModelExists($form);
        $this->assertSame('brouillon', $form->fresh()->status->value);
        $this->assertModelMissing($empty);
    }
}
