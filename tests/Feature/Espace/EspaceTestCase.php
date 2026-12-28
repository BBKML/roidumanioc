<?php

namespace Tests\Feature\Espace;

use App\Actions\CreateConnectionRequest;
use App\Actions\CreateCropOrder;
use App\Models\BuyerNeed;
use App\Models\BuyerProfile;
use App\Models\ConnectionRequest;
use App\Models\CropOffer;
use App\Models\CropOrder;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\Lesson;
use App\Models\MarketplaceListing;
use App\Models\ProducerProfile;
use App\Models\ShopProduct;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Socle des tests de « Mon espace » (panneau Filament `espace`) : un apprenant, un
 * producteur (avec une offre publiée), un acheteur (avec un besoin ouvert), un admin, un
 * tiers, et le catalogue minimal (formations, boutique, annonce).
 */
abstract class EspaceTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $learner;

    protected User $producerUser;

    protected ProducerProfile $producerProfile;

    protected CropOffer $offer;

    protected User $buyerUser;

    protected BuyerProfile $buyerProfile;

    protected BuyerNeed $need;

    protected User $admin;

    protected User $stranger;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        Filament::setCurrentPanel(Filament::getPanel('espace'));

        $this->learner = User::factory()->create(['name' => 'Awa Koné', 'phone' => '0701020304']);

        $this->producerUser = User::factory()->create(['name' => 'Koffi Producteur']);
        $this->producerProfile = ProducerProfile::create([
            'user_id' => $this->producerUser->id, 'business_name' => 'Ferme Kouassi',
            'zone' => 'Daloa', 'activity_type' => 'recolte',
        ]);
        $this->offer = CropOffer::create([
            'producer_profile_id' => $this->producerProfile->id, 'product_name' => 'Manioc frais',
            'quantity' => 100, 'unit' => 'kg', 'price_indicative' => 150, 'location' => 'Daloa',
            'status' => 'publiee', 'is_available' => true,
        ]);

        $this->buyerUser = User::factory()->create(['name' => 'Moussa Acheteur']);
        $this->buyerProfile = BuyerProfile::create([
            'user_id' => $this->buyerUser->id, 'company_name' => 'Attiéké Express',
            'buyer_type' => 'transformateur', 'zone' => 'Abidjan',
        ]);
        $this->need = BuyerNeed::create([
            'buyer_profile_id' => $this->buyerProfile->id, 'product_wanted' => 'Gari',
            'quantity' => 50, 'unit' => 'sac', 'frequency' => 'ponctuel', 'location' => 'Abidjan',
            'status' => 'ouvert',
        ]);

        $this->admin = User::factory()->admin()->create();
        $this->stranger = User::factory()->create();
    }

    protected function premiumFormation(): Formation
    {
        return Formation::create(['title' => 'Culture intensive', 'category' => 'Culture', 'price' => 15000, 'status' => 'publiee']);
    }

    /** Formation gratuite avec un module et deux leçons. */
    protected function freeFormation(): Formation
    {
        $formation = Formation::create(['title' => 'Bouturage du manioc', 'category' => 'Culture', 'price' => 0, 'status' => 'publiee']);
        $module = FormationModule::create(['formation_id' => $formation->id, 'title' => 'Les bases', 'position' => 1]);

        foreach (['Choisir ses boutures', 'Préparer le sol'] as $i => $title) {
            Lesson::create([
                'formation_id' => $formation->id, 'formation_module_id' => $module->id,
                'title' => $title, 'type' => 'video', 'position' => $i + 1,
                'content' => 'Contenu de la leçon '.($i + 1),
            ]);
        }

        return $formation;
    }

    protected function shopProduct(array $overrides = []): ShopProduct
    {
        return ShopProduct::create(array_merge([
            'name' => 'Engrais bio', 'category' => 'Intrants', 'price' => 12000, 'stock' => 10, 'is_active' => true,
        ], $overrides));
    }

    protected function listing(): MarketplaceListing
    {
        return MarketplaceListing::create([
            'user_id' => $this->producerUser->id, 'type' => 'Récolte', 'title' => '10 tonnes de manioc frais',
            'location' => 'Daloa', 'price_label' => '100 FCFA / Kg', 'seller_name' => 'Koffi', 'status' => 'validee',
        ]);
    }

    protected function connectionRequest(): ConnectionRequest
    {
        return app(CreateConnectionRequest::class)->handle($this->buyerUser, 'acheteur', $this->offer, 'Bonjour, intéressé par 20 kg.');
    }

    protected function cropOrder(): CropOrder
    {
        return app(CreateCropOrder::class)->handle(
            $this->buyerUser, $this->offer, 20.0, 'kg', 'Cocody', null, null, 'Mobile Money', null, null,
        );
    }
}
