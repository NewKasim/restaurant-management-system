<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Two days of sales, clock frozen at 2026-11-20 22:00 IST (FY 2026-27, 5% GST):
 *  19 Nov 13:10  Butter Chicken 320 + 2 Butter Naan 100 = 420 -> 441, paid UPI
 *  20 Nov 20:15  2 Paneer Tikka 480, 10% off -> 432 -> 453.60 -> 454, paid cash 254 + card 200
 *  20 Nov 21:00  Masala Chai x2 = 60 (takeaway) -> 63, bill voided (not counted)
 */
class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->sale('2026-11-19 13:10', 'T1', [['Butter Chicken', 1], ['Butter Naan', 2]], [], [['upi', 441]]);
        $this->sale('2026-11-20 20:15', 'T2', [['Paneer Tikka', 2]], ['discount_type' => 'percent', 'discount_value' => 10], [['cash', 254], ['card', 200]]);

        // Voided bill
        $this->at('2026-11-20 21:00');
        $order = $this->order(null, [['Masala Chai', 2]]);
        $this->actingAs($this->user('cashier'))->post("/orders/{$order->id}/bill", ['split_mode' => 'none']);
        $this->actingAs($this->user('manager'))->post("/orders/{$order->id}/bill/void", ['void_reason' => 'Test void']);

        $this->at('2026-11-20 22:00');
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

    protected function order(?string $table, array $items): Order
    {
        $this->actingAs($this->user('waiter'))->post('/orders', [
            'type' => $table ? 'dine_in' : 'takeaway',
            'restaurant_table_id' => $table ? RestaurantTable::where('number', $table)->value('id') : null,
            'items' => collect($items)->map(fn ($i) => ['menu_item_id' => MenuItem::where('name', $i[0])->value('id'), 'quantity' => $i[1]])->all(),
        ])->assertSessionHasNoErrors();

        return Order::latest('id')->firstOrFail();
    }

    protected function sale(string $time, string $table, array $items, array $discount, array $payments): void
    {
        $this->at($time);
        $order = $this->order($table, $items);
        $this->actingAs($this->user('cashier'))->post("/orders/{$order->id}/bill", ['split_mode' => 'none'] + $discount)->assertSessionHasNoErrors();
        $invoice = Invoice::latest('id')->first();
        foreach ($payments as [$method, $amount]) {
            $this->actingAs($this->user('cashier'))->post("/invoices/{$invoice->id}/payments", ['method' => $method, 'amount' => $amount])->assertSessionHasNoErrors();
        }
    }

    public function test_only_owner_and_manager_can_view_reports(): void
    {
        foreach (['owner', 'manager'] as $role) {
            foreach (['/reports', '/reports/monthly', '/reports/items', '/reports/payments', '/reports/gst'] as $url) {
                $this->actingAs($this->user($role))->get($url)->assertOk();
            }
        }
        foreach (['waiter', 'kitchen', 'cashier'] as $role) {
            $this->actingAs($this->user($role))->get('/reports')->assertForbidden();
            $this->actingAs($this->user($role))->get('/reports/items?export=csv')->assertForbidden();
        }
    }

    public function test_sales_summary_excludes_void_bills(): void
    {
        $svc = app(ReportService::class);
        [$from, $to] = $svc->range('custom', '2026-11-19', '2026-11-20');
        $inv = $svc->invoices($from, $to);
        $s = $svc->summary($inv, $svc->payments($from, $to), $from, $to);

        $this->assertSame(2, $s['bills']);
        $this->assertEquals(895, $s['net']);            // 441 + 454
        $this->assertEquals(895, $s['collected']);
        $this->assertEquals(900, $s['gross']);          // 420 + 480
        $this->assertEquals(48, $s['discount']);
        $this->assertEquals(852, $s['taxable']);        // 420 + 432
        $this->assertEquals(21.3, $s['cgst']);          // 10.50 + 10.80
        $this->assertEquals(447.5, $s['average']);
        $this->assertSame(1, $s['void_count']);
        $this->assertEquals(63, $s['void_amount']);

        $daily = $svc->daily($inv, $svc->payments($from, $to), $from, $to);
        $this->assertCount(2, $daily);
        $this->assertEquals(441, $daily[0]['net']);
        $this->assertEquals(454, $daily[1]['net']);

        $this->actingAs($this->user('owner'))->get('/reports?preset=custom&from=2026-11-19&to=2026-11-20')
            ->assertOk()->assertSee('₹895.00')->assertSee('1 void bills', false)->assertSee('Peak hours');
    }

    public function test_presets_and_monthly(): void
    {
        $svc = app(ReportService::class);
        [$from, $to] = $svc->range('today', null, null);
        $this->assertSame('2026-11-20', $from->toDateString());
        [$from, $to] = $svc->range('last_month', null, null);
        $this->assertSame(['2026-10-01', '2026-10-31'], [$from->toDateString(), $to->toDateString()]);
        [$from] = $svc->range(null, null, null); // default this month
        $this->assertSame('2026-11-01', $from->toDateString());

        $nov = $svc->monthly(2026)->first(fn ($m) => $m['month']->format('Y-m') === '2026-11');
        $this->assertSame(2, $nov['bills']);
        $this->assertEquals(895, $nov['net']);
        $this->assertSame('2026-04', $svc->monthly(2026)->first()['month']->format('Y-m'));

        $this->actingAs($this->user('manager'))->get('/reports/monthly')->assertOk()->assertSee('FY 2026-27')->assertSee('November 2026');
    }

    public function test_top_items_categories_and_payments(): void
    {
        $this->actingAs($this->user('manager'))->get('/reports/items?preset=custom&from=2026-11-19&to=2026-11-20')
            ->assertOk()->assertSeeInOrder(['Paneer Tikka', 'Butter Chicken'])->assertDontSee('Masala Chai');

        $this->actingAs($this->user('manager'))->get('/reports/items?preset=custom&from=2026-11-19&to=2026-11-20&sort=qty')
            ->assertOk()->assertSee('Starters')->assertSee('Main Course');

        $svc = app(ReportService::class);
        [$from, $to] = $svc->range('custom', '2026-11-19', '2026-11-20');
        $p = $svc->paymentSummary($svc->payments($from, $to), $from, $to);
        $byMethod = $p['methods']->keyBy(fn ($r) => $r['method']->value);
        $this->assertEquals(254, $byMethod['cash']['amount']);
        $this->assertEquals(441, $byMethod['upi']['amount']);
        $this->assertEquals(200, $byMethod['card']['amount']);
        $this->assertEquals(895, $p['total']);

        // Voided payment not counted
        Payment::where('method', 'card')->update(['voided_at' => now()]);
        $this->assertEquals(695, $svc->paymentSummary($svc->payments($from, $to), $from, $to)['total']);
    }

    public function test_gst_report_and_csv_exports(): void
    {
        $this->actingAs($this->user('owner'))->get('/reports/gst?preset=custom&from=2026-11-19&to=2026-11-20')
            ->assertOk()->assertSee('5%')->assertSee('₹852.00')->assertSee('No B2B bills');

        $csv = $this->actingAs($this->user('owner'))->get('/reports/gst?preset=custom&from=2026-11-19&to=2026-11-20&export=csv');
        $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $body = $csv->streamedContent();
        $this->assertStringContainsString('"Invoice no",Date,Customer', $body);
        $this->assertStringContainsString('INV/2627/0001', $body);
        $this->assertStringNotContainsString('void', $body);

        $sales = $this->actingAs($this->user('owner'))->get('/reports?preset=custom&from=2026-11-19&to=2026-11-20&export=csv')->streamedContent();
        $this->assertStringContainsString('2026-11-20,1,432,21.6,48,454,454', $sales);

        $items = $this->actingAs($this->user('owner'))->get('/reports/items?preset=custom&from=2026-11-19&to=2026-11-20&export=csv')->streamedContent();
        $this->assertStringContainsString('1,"Paneer Tikka",Starters,veg,2,480', $items);
    }
}
