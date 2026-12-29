<?php

namespace Tests\Feature;

use App\Enums\Feature;
use App\Enums\OrderStatus;
use App\Enums\PaymentDriver;
use App\Enums\PaymentMethod;
use App\Enums\Permission;
use App\Mail\OrderUpdate;
use App\Models\AccessGrant;
use App\Models\AccessPlan;
use App\Models\DigitalTitle;
use App\Models\Order;
use App\Models\User;
use App\Services\Library;
use App\Services\Orders;
use App\Support\PaymentSettings;
use App\Support\Settings;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->customer = User::factory()->create();
        app(Settings::class)->set(Feature::DigitalLibrary->settingKey(), 'live');
        app(Settings::class)->set(Feature::OnlineOrders->settingKey(), 'live');
        Mail::fake();
    }

    private function useSimulator(): void
    {
        app(PaymentSettings::class)->save(PaymentDriver::Simulator, null);
    }

    private function canRead(DigitalTitle $title): bool
    {
        return app(Library::class)->canRead($this->customer, $title);
    }

    /** @return array<string, string> */
    private function upi(): array
    {
        return ['method' => 'upi', 'reference' => 'UPI-1', 'paid_on' => now(config('vbc.timezone'))->toDateString()];
    }

    public function test_a_customer_pays_directly_and_the_team_opens_the_access(): void
    {
        app(PaymentSettings::class)->save(PaymentDriver::Manual, "UPI: vbc@example\nCall us");
        $title = DigitalTitle::factory()->create();

        $this->actingAs($this->customer)->post("/order/title/{$title->id}")->assertRedirect('/account/orders/'.Order::sole()->id);
        $order = Order::sole();
        $this->get("/account/orders/{$order->id}")->assertSee('UPI: vbc@example')->assertSee($order->code());
        $this->assertFalse($this->canRead($title));

        $this->actingAs(User::factory()->staff(Permission::Sales)->create())->post("/admin/orders/{$order->id}/paid", $this->upi())->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::Paid, $order->refresh()->status);
        $this->assertSame([250000, PaymentMethod::Upi], [$order->payments->sole()->amount_paise, $order->payments->sole()->method]);
        $this->assertTrue($order->grant->ends_at->isSameDay(now()->addMonthsNoOverflow(12)));
        $this->assertTrue($this->canRead($title));
        Mail::assertSent(OrderUpdate::class, 2);
    }

    public function test_ordering_twice_gives_the_same_open_order(): void
    {
        $title = DigitalTitle::factory()->create();
        $this->actingAs($this->customer);

        $this->post("/order/title/{$title->id}");
        $this->post("/order/title/{$title->id}");
        $this->assertSame(1, Order::count());

        $title->update(['price_paise' => 300000]);
        $this->post("/order/title/{$title->id}");
        $this->assertSame([250000, 300000], Order::orderBy('id')->pluck('amount_paise')->all());
    }

    public function test_the_simulator_can_fail_and_then_succeed_only_once(): void
    {
        $this->useSimulator();
        $title = DigitalTitle::factory()->create();

        $this->actingAs($this->customer)->post("/order/title/{$title->id}")->assertRedirect('/account/orders/'.Order::sole()->id.'/simulator');
        $order = Order::sole();
        $page = "/account/orders/{$order->id}/simulator";
        $this->assertTrue($order->is_test);

        $this->post($page, ['result' => 'failure'])->assertRedirect("/account/orders/{$order->id}");
        $this->assertSame(OrderStatus::Failed, $order->refresh()->status);
        $this->assertFalse($this->canRead($title));

        $this->post($page, ['result' => 'success']);
        $this->post($page, ['result' => 'success']);
        $this->assertSame([OrderStatus::Paid, 1, 1], [$order->refresh()->status, $order->payments()->count(), AccessGrant::count()]);
    }

    public function test_on_the_live_site_only_the_team_gets_the_simulator(): void
    {
        $this->useSimulator();
        $title = DigitalTitle::factory()->create();
        $old = Order::factory()->simulator()->create(['user_id' => $this->customer->id]);
        $this->app['env'] = 'production';

        $this->assertSame(PaymentDriver::Manual, app(Orders::class)->place($this->customer, $title)->driver);
        $this->assertSame(PaymentDriver::Simulator, app(Orders::class)->place(User::factory()->admin()->create(), $title)->driver);
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->actingAs($this->customer)->post("/account/orders/{$old->id}/simulator", ['result' => 'success'])->assertNotFound();
        $this->assertSame(OrderStatus::Pending, $old->refresh()->status);
    }

    public function test_renewing_early_adds_the_months_at_the_end(): void
    {
        $title = DigitalTitle::factory()->create(['months' => 3]);
        $orders = app(Orders::class);

        foreach ([1, 2] as $i) {
            $order = $orders->place($this->customer, $title);
            $orders->markPaid($order, PaymentMethod::Cash);
        }

        [$first, $second] = AccessGrant::orderBy('id')->get();
        $this->assertTrue($second->starts_at->equalTo($first->ends_at));
        $this->assertTrue($second->ends_at->isSameDay(now()->addMonthsNoOverflow(3)->addMonthsNoOverflow(3)));
    }

    public function test_a_refund_is_written_down_and_stops_the_access(): void
    {
        $title = DigitalTitle::factory()->create();
        $order = app(Orders::class)->place($this->customer, $title);
        app(Orders::class)->markPaid($order, PaymentMethod::Upi);
        $this->assertTrue($this->canRead($title));

        $this->actingAs(User::factory()->admin()->create());
        $this->post("/admin/orders/{$order->id}/refund")->assertSessionHasErrors('note');
        $this->post("/admin/orders/{$order->id}/refund", ['note' => 'Ordered by mistake'])->assertSessionHasNoErrors();
        $this->post("/admin/orders/{$order->id}/refund", ['note' => 'Again'])->assertSessionHasErrors('order');

        $this->assertSame([250000, -250000], $order->payments()->pluck('amount_paise')->all());
        $this->assertFalse($this->canRead($title));
        $this->assertDatabaseHas('activities', ['note' => 'Ordered by mistake']);
    }

    public function test_the_team_gives_free_access_only_with_a_reason(): void
    {
        $plan = AccessPlan::factory()->create();
        $form = ['email' => $this->customer->email, 'item' => "plan-{$plan->id}", 'months' => 1, 'amount' => 0];
        $this->actingAs(User::factory()->staff(Permission::Sales)->create());

        $this->post('/admin/orders', $form)->assertSessionHasErrors('note');
        $this->post('/admin/orders', ['amount' => 500] + $form)->assertSessionHasErrors('method');
        $this->post('/admin/orders', ['email' => 'nobody@example.com'] + $form)->assertSessionHasErrors('email');
        $this->assertSame(0, Order::count());

        $this->post('/admin/orders', $form + ['note' => 'Exhibition guest'])->assertSessionHasNoErrors();
        $this->assertSame([OrderStatus::Paid, 0], [Order::sole()->status, Order::sole()->payments()->count()]);
        $this->assertTrue($this->canRead(DigitalTitle::factory()->create()));
    }

    public function test_the_team_changes_stops_and_reopens_access_with_a_reason(): void
    {
        $title = DigitalTitle::factory()->create();
        $order = app(Orders::class)->place($this->customer, $title);
        app(Orders::class)->markPaid($order, PaymentMethod::Upi);
        $url = "/admin/access/{$order->grant->id}";
        $this->actingAs(User::factory()->staff(Permission::Sales)->create());

        $this->put($url, ['action' => 'stop'])->assertSessionHasErrors('note');
        $this->put($url, ['action' => 'stop', 'note' => 'Shared login'])->assertSessionHasNoErrors();
        $this->assertFalse($this->canRead($title));
        $this->put($url, ['action' => 'resume', 'note' => 'Solved'])->assertSessionHasNoErrors();
        $this->assertTrue($this->canRead($title));

        $end = now(config('vbc.timezone'))->addDays(40)->toDateString();
        $this->put($url, ['action' => 'end', 'ends_on' => $end, 'note' => 'Extra time'])->assertSessionHasNoErrors();
        $this->assertSame("{$end} 23:59", $order->grant->refresh()->ends_at->local('Y-m-d H:i'));
    }

    public function test_customers_only_open_and_cancel_their_own_orders(): void
    {
        $order = Order::factory()->create();
        $this->actingAs($this->customer);

        $this->get("/account/orders/{$order->id}")->assertForbidden();
        $this->post("/account/orders/{$order->id}/cancel")->assertForbidden();
        $this->post("/admin/orders/{$order->id}/paid", $this->upi())->assertForbidden();
        $this->actingAs($order->user)->post("/account/orders/{$order->id}/cancel")->assertRedirect();
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
    }

    public function test_a_cancelled_order_cannot_be_paid(): void
    {
        $order = Order::factory()->create();
        app(Orders::class)->cancel($order);

        $this->expectException(ValidationException::class);
        app(Orders::class)->markPaid($order, PaymentMethod::Upi);
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function notForSale(): array
    {
        return [
            'hidden' => [['is_active' => false]],
            'rights not confirmed' => [['rights_cleared_at' => null]],
            'pages not ready' => [['pages_ready' => 4]],
        ];
    }

    #[DataProvider('notForSale')]
    public function test_a_title_that_is_not_on_the_site_cannot_be_ordered(array $state): void
    {
        $title = DigitalTitle::factory()->create($state);

        $this->actingAs($this->customer)->post("/order/title/{$title->id}")->assertNotFound();
        $this->assertSame(0, Order::count());
    }

    public function test_a_free_title_cannot_be_ordered(): void
    {
        $this->actingAs($this->customer)->post('/order/title/'.DigitalTitle::factory()->free()->create()->id)->assertSessionHasErrors('order');
    }

    public function test_with_online_orders_off_customers_are_sent_to_the_contact_form(): void
    {
        app(Settings::class)->set(Feature::OnlineOrders->settingKey(), 'off');
        $title = DigitalTitle::factory()->create();

        $this->actingAs($this->customer)->get("/digital/{$title->slug}")->assertSee('Contact us to order');
        $this->post("/order/title/{$title->id}")->assertNotFound();
    }

    public function test_an_account_with_orders_cannot_delete_itself(): void
    {
        $order = Order::factory()->create();

        $this->actingAs($order->user)->delete('/profile', ['password' => 'password']);

        $this->assertModelExists($order->user);
    }
}
