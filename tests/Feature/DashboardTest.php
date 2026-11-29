<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Services\DashboardService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Clock frozen at 2026-11-20 13:30 IST, 5% GST:
 *  19 Nov 13:10  T1 Butter Chicken + 2 Butter Naan = 420 -> 441, paid UPI   (yesterday)
 *  20 Nov 12:30  T2 2 Paneer Tikka = 480 -> 504, paid cash                  (today)
 *  20 Nov 13:00  T3 Dal Makhani, still open, KOT pending 30 min (> 15 min delay)
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected Order $running;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->sale('2026-11-19 13:10', 'T1', [['Butter Chicken', 1], ['Butter Naan', 2]], 'upi', 441);
        $this->sale('2026-11-20 12:30', 'T2', [['Paneer Tikka', 2]], 'cash', 504);

        $this->at('2026-11-20 13:00');
        $this->running = $this->order('T3', [['Dal Makhani', 1]]);

        $this->at('2026-11-20 13:30');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function at(string $time): void
    {
        Carbon::setTestNow(Carbon::parse($time, config('app.timezone')));
    }

    protected function user(string $role): User
    {
        return User::where('email', "{$role}@restaurant.test")->firstOrFail();
    }

    protected function order(string $table, array $items): Order
    {
        $this->actingAs($this->user('waiter'))->post('/orders', [
            'type' => 'dine_in',
            'restaurant_table_id' => RestaurantTable::where('number', $table)->value('id'),
            'guests' => 2,
            'items' => collect($items)->map(fn ($i) => ['menu_item_id' => MenuItem::where('name', $i[0])->value('id'), 'quantity' => $i[1]])->all(),
        ])->assertSessionHasNoErrors();

        return Order::latest('id')->firstOrFail();
    }

    protected function sale(string $time, string $table, array $items, string $method, float $amount): void
    {
        $this->at($time);
        $order = $this->order($table, $items);
        $this->actingAs($this->user('cashier'))->post("/orders/{$order->id}/bill", ['split_mode' => 'none'])->assertSessionHasNoErrors();
        $invoice = Invoice::latest('id')->firstOrFail();
        $this->actingAs($this->user('cashier'))->post("/invoices/{$invoice->id}/payments", ['method' => $method, 'amount' => $amount])->assertSessionHasNoErrors();
    }

    public function test_numbers_for_owner(): void
    {
        $data = app(DashboardService::class)->build($this->user('owner'));

        $this->assertSame(504.0, $data['sales']['net']);
        $this->assertSame(441.0, $data['sales']['yesterday']);
        $this->assertSame(14.3, $data['sales']['change']);
        $this->assertSame(504.0, $data['sales']['collected']);
        $this->assertSame(1, $data['sales']['bills']);
        $this->assertSame(504.0, $data['paymentSplit']->firstWhere('method', PaymentMethod::Cash)['amount']);
        $this->assertSame(1, $data['orders']['count']);
        $this->assertSame(1, $data['tables']['occupied']);
        $this->assertSame(1, $data['kitchen']['pending']);
        $this->assertSame(1, $data['kitchen']['delayed']);
        $this->assertSame('Paneer Tikka', $data['topItems']->first()->item_name);

        $this->actingAs($this->user('owner'))->get('/dashboard')->assertOk()
            ->assertSee("Today's sale")->assertSee('₹504')->assertSee('14.3%')
            ->assertSee('Active orders')->assertSee('Occupied tables')->assertSee('1 delayed')
            ->assertSee('Top items today')->assertSee('Staff on duty now');
    }

    public function test_blocks_follow_role(): void
    {
        // Waiter: floor + kitchen, no money
        $this->actingAs($this->user('waiter'))->get('/dashboard')->assertOk()
            ->assertSee('Active orders')->assertSee('Occupied tables')->assertSee('Running orders')
            ->assertDontSee("Today's sale")->assertDontSee('Collection by mode')->assertDontSee('Top items today');

        // Kitchen: KOT counts only
        $this->actingAs($this->user('kitchen'))->get('/dashboard')->assertOk()
            ->assertSee('Kitchen (KOT)')->assertSee('Kitchen board')
            ->assertDontSee("Today's sale")->assertDontSee('Running orders')->assertDontSee('Occupied tables');

        // Cashier: today's collection, no reports / staff
        $this->actingAs($this->user('cashier'))->get('/dashboard')->assertOk()
            ->assertSee("Today's sale")->assertSee('Collection by mode')
            ->assertDontSee('Top items today')->assertDontSee('Staff on duty now');
    }

    public function test_ready_to_serve_on_waiter_dashboard(): void
    {
        $this->actingAs($this->user('kitchen'))->patch("/kitchen/orders/{$this->running->id}/batches/1", ['status' => 'preparing']);
        $this->actingAs($this->user('kitchen'))->patch("/kitchen/orders/{$this->running->id}/batches/1", ['status' => 'ready']);

        $this->actingAs($this->user('waiter'))->get('/dashboard')
            ->assertSee('Ready to serve (1)')->assertSee('1× Dal Makhani');

        // Kitchen cannot mark served, so no serve list there
        $this->actingAs($this->user('kitchen'))->get('/dashboard')->assertDontSee('Ready to serve');
    }

    public function test_live_endpoint_returns_partial_and_needs_login(): void
    {
        $this->app['auth']->forgetGuards();
        $this->get('/dashboard/live')->assertRedirect('/login');

        $this->actingAs($this->user('manager'))->get('/dashboard/live')->assertOk()
            ->assertSee('Active orders')->assertDontSee('<html', false);
    }

    public function test_refresh_and_delay_settings(): void
    {
        $owner = $this->user('owner');
        $base = ['restaurant_name' => setting('restaurant_name'), 'gst_rate' => '5', 'service_charge_rate' => '0', 'currency_symbol' => '₹', 'invoice_prefix' => 'INV'];
        $this->actingAs($owner)->get('/settings')->assertSee('Dashboard auto refresh');

        $this->actingAs($owner)->put('/settings', $base + ['dashboard_refresh_seconds' => 7])->assertSessionHasErrors('dashboard_refresh_seconds');
        $this->actingAs($owner)->put('/settings', $base + ['kitchen_delay_minutes' => 45, 'dashboard_refresh_seconds' => 60])->assertSessionHasNoErrors();

        $this->assertSame('60', setting('dashboard_refresh_seconds'));
        // 30 min old KOT is no longer "delayed" with a 45 min limit
        $this->assertSame(0, app(DashboardService::class)->kitchen()['delayed']);
        $this->actingAs($owner)->get('/dashboard')->assertSee(', 60)', false);
    }
}
