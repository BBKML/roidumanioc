<?php

namespace Tests\Feature\Filament;

use App\Actions\Admin\ManageMember;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\UserResource;
use App\Mail\ContactReplyMail;
use App\Mail\MemberWelcomeMail;
use App\Mail\OrderUpdateMail;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/** Commandes boutique, membres, boîte de réception : écrans Filament + actions métier. */
class OperationsResourcesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->admin = User::factory()->admin()->create();
    }

    private function order(array $overrides = []): Order
    {
        $customer = User::factory()->create(['email' => 'client@example.ci']);

        return Order::create(array_merge([
            'user_id' => $customer->id,
            'customer_name' => 'Client Test',
            'item_label' => 'Sac de gari 25 kg',
            'amount' => 12500,
            'status' => 'validee',
        ], $overrides));
    }

    /* ---------------- Commandes ---------------- */

    public function test_orders_list_and_detail_open(): void
    {
        $order = $this->order();

        $this->actingAs($this->admin)->get(OrderResource::getUrl())->assertOk()->assertSee('Sac de gari 25 kg');
        $this->actingAs($this->admin)->get(OrderResource::getUrl('view', ['record' => $order]))->assertOk()->assertSee('Client Test');
    }

    public function test_an_order_is_shipped_then_delivered_and_the_client_is_told(): void
    {
        $order = $this->order();

        Livewire::actingAs($this->admin)->test(ListOrders::class)
            ->callAction(TestAction::make('ship')->table($order));
        $this->assertSame(OrderStatus::Expediee, $order->fresh()->status);

        Livewire::actingAs($this->admin)->test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('deliver');
        $this->assertSame(OrderStatus::Livree, $order->fresh()->status);

        Mail::assertSent(OrderUpdateMail::class, 2);
    }

    public function test_cancelling_for_an_absent_client_adds_a_delivery_strike(): void
    {
        $order = $this->order();

        Livewire::actingAs($this->admin)->test(ListOrders::class)
            ->callAction(TestAction::make('cancel')->table($order), ['reason' => 'no_show']);

        $this->assertSame(OrderStatus::Refuse, $order->fresh()->status);
        $this->assertSame(1, (int) $order->user->fresh()->delivery_strikes);
    }

    /* ---------------- Membres ---------------- */

    public function test_members_list_and_profile_open(): void
    {
        $member = User::factory()->create(['name' => 'Awa Koné']);

        $this->actingAs($this->admin)->get(UserResource::getUrl())->assertOk()->assertSee('Awa Koné');
        $this->actingAs($this->admin)->get(UserResource::getUrl('view', ['record' => $member]))->assertOk()->assertSee('Awa Koné');
    }

    public function test_an_admin_creates_a_member_with_a_phone_only(): void
    {
        Livewire::actingAs($this->admin)->test(ListUsers::class)
            ->callAction('createMember', ['name' => 'Koffi Yao', 'email' => '', 'phone' => '+225 07 11 22 33 44', 'role' => UserRole::Apprenant->value])
            ->assertHasNoFormErrors();

        $member = User::where('name', 'Koffi Yao')->firstOrFail();
        $this->assertSame('0711223344', $member->phone);
        $this->assertSame(UserRole::Apprenant, $member->role);
        Mail::assertNotSent(MemberWelcomeMail::class); // pas d'e-mail → rien n'est envoyé
    }

    public function test_creating_a_member_requires_an_email_or_a_phone(): void
    {
        Livewire::actingAs($this->admin)->test(ListUsers::class)
            ->callAction('createMember', ['name' => 'Sans contact', 'email' => '', 'phone' => '', 'role' => UserRole::Apprenant->value]);

        $this->assertDatabaseMissing('users', ['name' => 'Sans contact']);
    }

    public function test_a_member_can_be_suspended_but_the_admin_never_acts_on_their_own_account(): void
    {
        $member = User::factory()->create();

        Livewire::actingAs($this->admin)->test(ViewUser::class, ['record' => $member->getRouteKey()])
            ->callAction('toggleSuspend');
        $this->assertSame(UserStatus::Suspendu, $member->fresh()->status);

        Livewire::actingAs($this->admin)->test(ViewUser::class, ['record' => $this->admin->getRouteKey()])
            ->assertActionHidden('toggleSuspend')
            ->assertActionHidden('toggleRole')
            ->assertActionHidden('deleteMember');
    }

    public function test_the_last_active_admin_cannot_be_demoted(): void
    {
        $onlyActiveAdmin = User::factory()->admin()->create();
        $this->admin->forceFill(['status' => UserStatus::Suspendu])->save();

        $result = ManageMember::toggleRole($onlyActiveAdmin->id, $this->admin);

        $this->assertFalse($result['ok']);
        $this->assertSame(UserRole::Admin, $onlyActiveAdmin->fresh()->role);
    }

    /* ---------------- Boîte de réception ---------------- */

    public function test_opening_a_message_marks_it_read_and_reply_is_sent(): void
    {
        $message = ContactMessage::create([
            'name' => 'Yao N.', 'email' => 'yao@example.ci', 'phone' => '0700000000',
            'subject' => 'Boutures', 'message' => 'Bonjour, avez-vous des boutures disponibles ?',
        ]);

        $this->actingAs($this->admin)->get(ContactMessageResource::getUrl())->assertOk()->assertSee('Boutures');

        Livewire::actingAs($this->admin)->test(ViewContactMessage::class, ['record' => $message->getRouteKey()])
            ->callAction('reply', ['body' => 'Oui, nous en avons — passez nous voir.'])
            ->assertHasNoFormErrors();

        $message->refresh();
        $this->assertNotNull($message->replied_at);
        $this->assertSame('traite', $message->status->value);
        Mail::assertSent(ContactReplyMail::class);
    }
}
