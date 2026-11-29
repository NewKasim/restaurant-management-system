<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Services\SettingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Demo loyalty settings: 5 points per ₹100, 1 point = ₹1, min 50, max 50% of bill.
 * Rahul Sharma (9811111111) starts with 120 points.
 */
class CustomerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function user(string $role): User
    {
        return User::where('email', "{$role}@restaurant.test")->firstOrFail();
    }

    protected function rahul(): Customer
    {
        return Customer::where('phone', '9811111111')->firstOrFail();
    }

    /** Butter Chicken 320 + 2 Butter Naan 100 = 420 */
    protected function placeOrder(array $customer = []): Order
    {
        $this->actingAs($this->user('waiter'))->post('/orders', [
            'type' => 'dine_in',
            'restaurant_table_id' => RestaurantTable::where('number', 'T1')->value('id'),
            'items' => [
                ['menu_item_id' => MenuItem::where('name', 'Butter Chicken')->value('id'), 'quantity' => 1],
                ['menu_item_id' => MenuItem::where('name', 'Butter Naan')->value('id'), 'quantity' => 2],
            ],
        ] + $customer)->assertSessionHasNoErrors();

        return Order::latest('id')->firstOrFail();
    }

    protected function bill(Order $order, array $data)
    {
        return $this->actingAs($this->user('cashier'))->post("/orders/{$order->id}/bill", $data + ['split_mode' => 'none']);
    }

    public function test_access_by_role(): void
    {
        foreach (['owner', 'manager', 'waiter', 'cashier'] as $role) {
            $this->actingAs($this->user($role))->get('/customers')->assertOk()->assertSee('Rahul Sharma');
            $this->actingAs($this->user($role))->get('/customers/'.$this->rahul()->id)->assertOk()->assertSee('Loyalty points history');
        }
        $this->actingAs($this->user('kitchen'))->get('/customers')->assertForbidden();
        $this->actingAs($this->user('kitchen'))->get('/customers/lookup?phone=9811111111')->assertForbidden();
    }

    public function test_create_customer_and_phone_validation(): void
    {
        $this->actingAs($this->user('waiter'))->post('/customers', ['name' => 'Neha Gupta', 'phone' => '98777 66655', 'notes' => 'Allergic to nuts'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('customers', ['phone' => '9877766655', 'name' => 'Neha Gupta']);

        $this->actingAs($this->user('waiter'))->post('/customers', ['name' => 'X', 'phone' => '9877766655'])->assertSessionHasErrors('phone');
        $this->actingAs($this->user('waiter'))->post('/customers', ['name' => 'X', 'phone' => '1234567890'])->assertSessionHasErrors('phone');
    }

    public function test_order_links_customer_and_lookup_returns_points(): void
    {
        $this->actingAs($this->user('waiter'))->getJson('/customers/lookup?phone=9811111111')
            ->assertOk()->assertJsonPath('customer.name', 'Rahul Sharma')->assertJsonPath('customer.points', 120);
        $this->actingAs($this->user('waiter'))->getJson('/customers/lookup?phone=9000000001')->assertJsonPath('customer', null);

        // Known customer
        $order = $this->placeOrder(['customer_phone' => '9811111111']);
        $this->assertSame($this->rahul()->id, $order->customer_id);

        // New phone (takeaway) creates the customer
        $this->actingAs($this->user('waiter'))->post('/orders', [
            'type' => 'takeaway', 'customer_phone' => '9000000001', 'customer_name' => 'Vikas',
            'items' => [['menu_item_id' => MenuItem::where('name', 'Masala Chai')->value('id'), 'quantity' => 2]],
        ])->assertSessionHasNoErrors();
        $vikas = Customer::where('phone', '9000000001')->firstOrFail();
        $this->assertSame('Vikas', $vikas->name);
        $this->assertSame($vikas->id, Order::latest('id')->value('customer_id'));
    }

    public function test_redeem_points_on_bill_and_earn_on_payment(): void
    {
        $order = $this->placeOrder(['customer_phone' => '9811111111']);

        // Rules
        $this->bill($order, ['redeem_points' => 30])->assertSessionHasErrors('redeem_points');   // below min 50
        $this->bill($order, ['redeem_points' => 130])->assertSessionHasErrors('redeem_points');  // has only 120
        $this->bill($order, ['redeem_points' => 100, 'split_mode' => 'equal', 'split_count' => 2])->assertSessionHasErrors('redeem_points');

        // Preview shows customer + max usable
        $this->actingAs($this->user('cashier'))->postJson("/orders/{$order->id}/bill/preview", ['split_mode' => 'none'])
            ->assertJsonPath('loyalty.points', 120)->assertJsonPath('loyalty.max', 120);

        // 420 - 100 points = 320 taxable + 5% GST = 336
        $this->bill($order, ['redeem_points' => 100])->assertSessionHasNoErrors();
        $invoice = Invoice::firstOrFail();
        $this->assertSame(100, $invoice->loyalty_points_redeemed);
        $this->assertEquals(100, (float) $invoice->loyalty_discount);
        $this->assertEquals(320, (float) $invoice->taxable_amount);
        $this->assertEquals(336, (float) $invoice->grand_total);
        $this->assertSame($this->rahul()->id, $invoice->customer_id);
        $this->assertSame(20, $this->rahul()->loyalty_points);

        $this->actingAs($this->user('cashier'))->get("/invoices/{$invoice->id}")->assertSee('Loyalty points (100 pts)');

        // Paid -> earn floor(336 x 5 / 100) = 16
        $this->actingAs($this->user('cashier'))->post("/invoices/{$invoice->id}/payments", ['method' => 'upi', 'amount' => 336])->assertSessionHasNoErrors();
        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
        $this->assertSame(36, $this->rahul()->loyalty_points);
        $this->assertSame(36, (int) $this->rahul()->loyaltyTransactions()->sum('points') + 0); // ledger = balance

        $this->actingAs($this->user('manager'))->get('/customers/'.$this->rahul()->id)
            ->assertSee('Earned on bill')->assertSee('Redeemed on bill')->assertSee('Butter Chicken');
    }

    public function test_void_bill_refunds_points_and_void_payment_takes_back_earned(): void
    {
        $order = $this->placeOrder(['customer_phone' => '9811111111']);
        $this->bill($order, ['redeem_points' => 60])->assertSessionHasNoErrors();
        $this->assertSame(60, $this->rahul()->loyalty_points);

        $this->actingAs($this->user('manager'))->post("/orders/{$order->id}/bill/void", ['void_reason' => 'Wrong items'])->assertSessionHasNoErrors();
        $this->assertSame(120, $this->rahul()->loyalty_points);

        // Bill again in 2 split bills (no redemption); pay bill 1 fully
        $this->bill($order, ['split_mode' => 'equal', 'split_count' => 2])->assertSessionHasNoErrors();
        $bill1 = $order->activeInvoices()->orderBy('split_no')->first();
        $this->actingAs($this->user('cashier'))->post("/invoices/{$bill1->id}/payments", ['method' => 'cash', 'amount' => $bill1->grand_total]);
        $earned = (int) floor((float) $bill1->grand_total * 5 / 100);
        $this->assertSame(120 + $earned, $this->rahul()->loyalty_points);

        // Void that payment (order still billed) -> earned points taken back
        $this->actingAs($this->user('manager'))->post('/payments/'.Payment::first()->id.'/void', ['void_reason' => 'Entered twice'])->assertSessionHasNoErrors();
        $this->assertSame(120, $this->rahul()->loyalty_points);
    }

    public function test_manual_adjust_and_delete_rules(): void
    {
        $rahul = $this->rahul();

        $this->actingAs($this->user('waiter'))->post("/customers/{$rahul->id}/points", ['points' => 50, 'reason' => 'Bonus'])->assertForbidden();
        $this->actingAs($this->user('manager'))->post("/customers/{$rahul->id}/points", ['points' => 50, 'reason' => 'Birthday bonus'])->assertSessionHasNoErrors();
        $this->assertSame(170, $rahul->fresh()->loyalty_points);
        $this->actingAs($this->user('manager'))->post("/customers/{$rahul->id}/points", ['points' => -500, 'reason' => 'Wrong'])->assertSessionHasErrors('points');
        $this->actingAs($this->user('manager'))->post("/customers/{$rahul->id}/points", ['points' => 0, 'reason' => 'x'])->assertSessionHasErrors('points');

        // Customer with orders cannot be deleted; without orders can (owner/manager only)
        $this->placeOrder(['customer_phone' => '9811111111']);
        $this->actingAs($this->user('owner'))->delete("/customers/{$rahul->id}")->assertSessionHas('error');
        $amit = Customer::where('phone', '9833333333')->first();
        $this->actingAs($this->user('waiter'))->delete("/customers/{$amit->id}")->assertForbidden();
        $this->actingAs($this->user('owner'))->delete("/customers/{$amit->id}")->assertRedirect('/customers');
        $this->assertModelMissing($amit);
    }

    public function test_loyalty_settings_and_disabled_program(): void
    {
        $this->actingAs($this->user('owner'))->put('/settings', array_merge($this->settingsPayload(), [
            'loyalty_enabled' => 0, 'loyalty_points_per_100' => 10, 'loyalty_point_value' => 0.5, 'loyalty_min_redeem' => 20, 'loyalty_max_redeem_percent' => 30,
        ]))->assertSessionHasNoErrors();
        $this->assertSame('10', setting('loyalty_points_per_100'));

        $order = $this->placeOrder(['customer_phone' => '9811111111']);
        $this->bill($order, ['redeem_points' => 60])->assertSessionHasErrors('redeem_points');
    }

    protected function settingsPayload(): array
    {
        return collect(app(SettingService::class)->all())->except(['logo_path'])->map(fn ($v) => $v ?? '')->all();
    }
}
