<?php

namespace Tests\Feature\Espace;

use App\Enums\EnrollmentStatus;
use App\Filament\Espace\Pages\Account;
use App\Filament\Espace\Pages\BuyerProfileSettings;
use App\Filament\Espace\Pages\Catalog;
use App\Filament\Espace\Pages\Community;
use App\Filament\Espace\Pages\Dashboard;
use App\Filament\Espace\Pages\Marketplace;
use App\Filament\Espace\Pages\MyPayments;
use App\Filament\Espace\Pages\Orders;
use App\Filament\Espace\Pages\ProducerProfileSettings;
use App\Filament\Espace\Pages\Progress;
use App\Models\Enrollment;
use App\Models\Formation;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ShopProduct;
use App\Models\User;
use App\Support\MemberSpaces;
use Illuminate\Testing\TestResponse;

/**
 * Menu et tableau de bord selon ce que le membre a VRAIMENT (retour client : un acheteur de
 * formation voyait la marketplace, la communauté et les espaces producteur/acheteur).
 */
class MemberMenuTest extends EspaceTestCase
{
    /** Liens de la barre latérale (href des entrées de navigation). */
    private function sidebar(TestResponse $response): string
    {
        $html = $response->getContent();
        $start = strpos($html, 'fi-sidebar-nav');

        return $start === false ? '' : substr($html, $start, strpos($html, '</nav>', $start) - $start);
    }

    private function sidebarLinks(TestResponse $response): array
    {
        preg_match_all('/href="([^"]+)"/', $this->sidebar($response), $links);

        return array_values(array_unique($links[1]));
    }

    private function enroll(User $user, Formation $formation, string $status = 'validee'): Enrollment
    {
        return Enrollment::create(['user_id' => $user->id, 'formation_id' => $formation->id, 'status' => $status, 'enrolled_at' => now()]);
    }

    public function test_a_formation_buyer_only_sees_formations_and_account(): void
    {
        $this->enroll($this->learner, $this->freeFormation());

        $response = $this->actingAs($this->learner)->get(Dashboard::getUrl())->assertOk();
        $links = $this->sidebarLinks($response);

        $this->assertContains(Catalog::getUrl(), $links);
        $this->assertContains(Progress::getUrl(), $links);
        $this->assertContains(Account::getUrl(), $links);
        foreach ([Marketplace::getUrl(), Orders::getUrl(), Community::getUrl(), ProducerProfileSettings::getUrl(), BuyerProfileSettings::getUrl()] as $hidden) {
            $this->assertNotContains($hidden, $links);
        }

        $response->assertDontSee('Devenir producteur')
            ->assertDontSee('Vous produisez ou recherchez')
            ->assertDontSee(Community::getUrl(), false)
            ->assertSee('Reprenez votre apprentissage');
    }

    public function test_a_shop_customer_also_finds_the_marketplace_and_their_orders_but_not_the_community(): void
    {
        $this->enroll($this->learner, $this->freeFormation());
        Order::create([
            'user_id' => $this->learner->id, 'customer_name' => 'Awa Koné', 'contact_phone' => '0701020304',
            'orderable_type' => ShopProduct::class,
            'orderable_id' => $this->shopProduct()->id, 'item_label' => 'Boutures', 'quantity' => 1,
            'amount' => 1000, 'status' => 'validee', 'payment_mode' => 'on_delivery',
        ]);

        $links = $this->sidebarLinks($this->actingAs($this->learner)->get(Dashboard::getUrl()));

        $this->assertContains(Marketplace::getUrl(), $links);
        $this->assertContains(Orders::getUrl(), $links);
        $this->assertNotContains(Community::getUrl(), $links);
    }

    public function test_a_producer_without_formations_gets_their_space_and_the_marketplace_not_the_learning_menu(): void
    {
        $response = $this->actingAs($this->producerUser)->get(Dashboard::getUrl())->assertOk();
        $links = $this->sidebarLinks($response);

        $this->assertContains(ProducerProfileSettings::getUrl(), $links);
        $this->assertContains(Marketplace::getUrl(), $links);
        $this->assertContains(Community::getUrl(), $links);
        $this->assertNotContains(Catalog::getUrl(), $links);
        $this->assertNotContains(Progress::getUrl(), $links);
        $this->assertNotContains(BuyerProfileSettings::getUrl(), $links);

        $response->assertSee('Espace producteur')
            ->assertSee('Publiez vos produits et répondez aux acheteurs.')
            ->assertDontSee('Reprenez votre apprentissage')
            ->assertDontSee('Vous achetez aussi des produits agricoles ?');
    }

    public function test_the_producer_profile_entry_has_no_upsell_badge(): void
    {
        $nav = $this->sidebar($this->actingAs($this->producerUser)->get(Dashboard::getUrl()));

        $this->assertStringContainsString('Profil producteur', $nav);
        $this->assertStringNotContainsString('Activer', $nav);
        $this->assertStringNotContainsString('Devenir', $nav);
    }

    public function test_a_brand_new_account_gets_three_clear_doors(): void
    {
        $response = $this->actingAs($this->stranger)->get(Dashboard::getUrl())->assertOk();
        $links = $this->sidebarLinks($response);

        $this->assertContains(Catalog::getUrl(), $links);
        $this->assertNotContains(Marketplace::getUrl(), $links);
        $this->assertNotContains(Progress::getUrl(), $links);

        $response->assertSee('Bienvenue ! Par où voulez-vous commencer ?')
            ->assertSee('Me former')
            ->assertSee('Vendre mes produits')
            ->assertSee('Acheter des produits');
    }

    public function test_hidden_entries_stay_reachable_by_their_address(): void
    {
        $this->enroll($this->learner, $this->freeFormation());

        $this->actingAs($this->learner)->get(Marketplace::getUrl())->assertOk();
        $this->actingAs($this->learner)->get(Community::getUrl())->assertOk();
    }

    public function test_the_account_page_offers_the_other_spaces(): void
    {
        $this->actingAs($this->learner)->get(Account::getUrl())->assertOk()
            ->assertSee('Devenir producteur')
            ->assertSee('Devenir acheteur')
            ->assertDontSee('Découvrir nos formations');

        $this->actingAs($this->producerUser)->get(Account::getUrl())->assertOk()
            ->assertSee('Découvrir nos formations')
            ->assertSee('Devenir acheteur');
    }

    public function test_formation_payments_have_their_own_page_separate_from_orders(): void
    {
        $formation = $this->premiumFormation();
        $enrollment = $this->enroll($this->learner, $formation, EnrollmentStatus::Paiement->value);
        Payment::create([
            'user_id' => $this->learner->id,
            'payable_type' => Formation::class, 'payable_id' => $formation->id,
            'enrollment_id' => $enrollment->id, 'label' => 'Formation — '.$formation->title,
            'amount' => 15000, 'method' => 'wave', 'declared_amount' => 15000,
        ]);

        $links = $this->sidebarLinks($this->actingAs($this->learner)->get(Dashboard::getUrl()));
        $this->assertContains(MyPayments::getUrl(), $links);

        $this->actingAs($this->learner)->get(MyPayments::getUrl())->assertOk()->assertSee('Formation — Culture intensive');
        $this->actingAs($this->learner)->get(Orders::getUrl())->assertOk()->assertDontSee('Formation — Culture intensive');
    }

    public function test_the_computation_is_shared_within_a_request_and_can_be_refreshed(): void
    {
        $spaces = MemberSpaces::for($this->learner);
        $this->assertFalse($spaces->hasFormations);

        $this->enroll($this->learner, $this->freeFormation());
        $this->assertSame($spaces, MemberSpaces::for($this->learner));

        MemberSpaces::forget($this->learner);
        $this->assertTrue(MemberSpaces::for($this->learner)->hasFormations);
    }
}
