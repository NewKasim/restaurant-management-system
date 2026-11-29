<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Models\Invoice;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Services\BillingService;
use App\Support\AmountInWords;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    protected Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class); // GST 5% => CGST 2.5 + SGST 2.5

        // Paneer Tikka 240 x 2 + Butter Naan 50 x 4 + Sweet Lassi 80 x 1 = 760
        $this->actingAs($this->user('waiter'))->post('/orders', [
            'type' => 'dine_in',
            'restaurant_table_id' => RestaurantTable::where('number', 'T3')->value('id'),
            'items' => [
                ['menu_item_id' => $this->menuId('Paneer Tikka'), 'quantity' => 2],
                ['menu_item_id' => $this->menuId('Butter Naan'), 'quantity' => 4],
                ['menu_item_id' => $this->menuId('Sweet Lassi'), 'quantity' => 1],
            ],
        ]);
        $this->order = Order::firstOrFail();
    }

    protected function user(string $role): User
    {
        return User::where('email', "{$role}@restaurant.test")->firstOrFail();
    }

    protected function menuId(string $name): int
    {
        return MenuItem::where('name', $name)->value('id');
    }

    protected function bill(array $data = [], string $role = 'cashier')
    {
        return $this->actingAs($this->user($role))->post("/orders/{$this->order->id}/bill", $data + ['split_mode' => 'none']);
    }

    public function test_simple_gst_bill(): void
    {
        $this->actingAs($this->user('cashier'))->get("/orders/{$this->order->id}/bill")->assertOk()->assertSee('Generate bill');

        $this->bill()->assertRedirect("/orders/{$this->order->id}")->assertSessionHasNoErrors();

        $invoice = Invoice::firstOrFail();
        $this->assertSame('760.00', $invoice->subtotal);
        $this->assertSame('760.00', $invoice->taxable_amount);
        $this->assertSame('19.00', $invoice->cgst_amount);   // 2.5%
        $this->assertSame('19.00', $invoice->sgst_amount);
        $this->assertSame('798.00', $invoice->grand_total);
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);
        $this->assertSame('27ABCDE1234F1Z5', $invoice->seller['gstin']);
        $this->assertMatchesRegularExpression('#^INV/\d{4}/0001$#', $invoice->invoice_number);
        $this->assertCount(3, $invoice->items);
        $this->assertSame(OrderStatus::Billed, $this->order->fresh()->status);
    }

    public function test_percent_discount_service_charge_and_round_off(): void
    {
        setting()->setMany(['service_charge_rate' => '10']);

        $this->bill(['discount_type' => 'percent', 'discount_value' => '10', 'apply_service_charge' => '1']);

        $invoice = Invoice::firstOrFail();
        // 760 - 76 = 684; service 10% = 68.40; taxable 752.40; cgst = sgst = 18.81; total 790.02 -> 790
        $this->assertSame('76.00', $invoice->discount_amount);
        $this->assertSame('68.40', $invoice->service_charge_amount);
        $this->assertSame('752.40', $invoice->taxable_amount);
        $this->assertSame('18.81', $invoice->cgst_amount);
        $this->assertSame('-0.02', $invoice->round_off);
        $this->assertSame('790.00', $invoice->grand_total);
    }

    public function test_flat_discount_validation(): void
    {
        $this->bill(['discount_type' => 'flat', 'discount_value' => '5000'])->assertSessionHasErrors('discount_value');
        $this->bill(['discount_type' => 'percent', 'discount_value' => '150'])->assertSessionHasErrors('discount_value');
        $this->assertSame(0, Invoice::count());

        $this->bill(['discount_type' => 'flat', 'discount_value' => '60'])->assertSessionHasNoErrors();
        $this->assertSame('700.00', Invoice::first()->taxable_amount);
    }

    public function test_equal_split_three_ways_adds_up(): void
    {
        $this->bill(['split_mode' => 'equal', 'split_count' => 3, 'discount_type' => 'flat', 'discount_value' => '100']);

        $invoices = Invoice::orderBy('split_no')->get();
        $this->assertCount(3, $invoices);
        $this->assertSame([1, 2, 3], $invoices->pluck('split_no')->all());
        $this->assertTrue($invoices->every(fn ($i) => $i->split_count === 3));

        // Shares add up exactly to the order (no paisa lost)
        $this->assertEqualsWithDelta(760.00, $invoices->sum(fn ($i) => (float) $i->subtotal), 0.001);
        $this->assertEqualsWithDelta(100.00, $invoices->sum(fn ($i) => (float) $i->discount_amount), 0.001);
        $this->assertSame('0.667', $invoices[0]->items->firstWhere('item_name', 'Paneer Tikka')->quantity);

        // Sequential invoice numbers
        $this->assertSame([1, 2, 3], $invoices->pluck('sequence')->all());
    }

    public function test_split_by_items(): void
    {
        $items = $this->order->items()->orderBy('id')->get();

        // empty bill 2 in between -> error
        $this->bill(['split_mode' => 'items', 'item_splits' => [$items[0]->id => 1, $items[1]->id => 3, $items[2]->id => 3]])
            ->assertSessionHasErrors('item_splits');

        $this->bill(['split_mode' => 'items', 'item_splits' => [$items[0]->id => 1, $items[1]->id => 2, $items[2]->id => 2]])
            ->assertSessionHasNoErrors();

        [$a, $b] = Invoice::orderBy('split_no')->get();
        $this->assertSame('480.00', $a->subtotal);   // paneer
        $this->assertSame('280.00', $b->subtotal);   // naan + lassi
        $this->assertSame('504.00', $a->grand_total);
        $this->assertSame('294.00', $b->grand_total);
    }

    public function test_live_preview_returns_json(): void
    {
        $this->actingAs($this->user('cashier'))
            ->postJson("/orders/{$this->order->id}/bill/preview", ['split_mode' => 'equal', 'split_count' => 2])
            ->assertOk()
            ->assertJsonCount(2, 'bills')
            ->assertJsonPath('bills.0.split_count', 2);

        $this->actingAs($this->user('cashier'))
            ->postJson("/orders/{$this->order->id}/bill/preview", ['split_mode' => 'none', 'discount_type' => 'flat', 'discount_value' => 9999])
            ->assertStatus(422)->assertJsonValidationErrors('discount_value');

        $this->assertSame(0, Invoice::count()); // preview saves nothing
    }

    public function test_billed_order_is_locked_and_void_reopens_it(): void
    {
        $this->bill();
        $invoice = Invoice::first();

        // No more items, no second bill
        $this->actingAs($this->user('waiter'))->post("/orders/{$this->order->id}/items", [
            'items' => [['menu_item_id' => $this->menuId('Masala Chai'), 'quantity' => 1]],
        ])->assertForbidden();
        $this->bill()->assertForbidden();

        // Billed order still on kitchen board and table still occupied
        $this->actingAs($this->user('kitchen'))->get('/kitchen/board')->assertSee('Table T3');
        $this->actingAs($this->user('waiter'))->get('/tables')->assertSee($this->order->order_number);

        // Cashier cannot void; manager can with reason
        $this->actingAs($this->user('cashier'))->post("/orders/{$this->order->id}/bill/void", ['void_reason' => 'wrong'])->assertForbidden();
        $this->actingAs($this->user('manager'))->post("/orders/{$this->order->id}/bill/void", [])->assertSessionHasErrors('void_reason');
        $this->actingAs($this->user('manager'))->post("/orders/{$this->order->id}/bill/void", ['void_reason' => 'Guest added dessert'])->assertRedirect();

        $this->assertSame(InvoiceStatus::Void, $invoice->fresh()->status);
        $this->assertSame(OrderStatus::Open, $this->order->fresh()->status);

        // Re-bill gets a new number (void number is never reused)
        $this->bill();
        $this->assertSame(2, Invoice::max('sequence'));
    }

    public function test_invoice_views_pdf_and_access(): void
    {
        $this->bill(['customer_gstin' => '29abcde1234f1z5', 'customer_name' => 'Acme Pvt Ltd']);
        $invoice = Invoice::first();

        $this->actingAs($this->user('cashier'))->get("/invoices/{$invoice->id}")->assertOk()
            ->assertSee('TAX INVOICE')->assertSee($invoice->invoice_number)->assertSee('29ABCDE1234F1Z5')
            ->assertSee('CGST @ 2.5%')->assertSee('Rupees Seven Hundred Ninety Eight Only');
        $this->actingAs($this->user('waiter'))->get("/invoices/{$invoice->id}/print")->assertOk()->assertSee('TOTAL');

        $pdf = $this->actingAs($this->user('cashier'))->get("/invoices/{$invoice->id}/pdf");
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->actingAs($this->user('cashier'))->get('/invoices')->assertOk()->assertSee($invoice->invoice_number);
        $this->actingAs($this->user('waiter'))->get('/invoices')->assertForbidden();
        $this->actingAs($this->user('kitchen'))->get("/invoices/{$invoice->id}")->assertForbidden();
        $this->actingAs($this->user('waiter'))->get("/orders/{$this->order->id}/bill")->assertForbidden();
    }

    public function test_financial_year_and_amount_in_words(): void
    {
        $billing = app(BillingService::class);
        $this->assertSame('2627', $billing->financialYear(Carbon::create(2026, 11, 29)));
        $this->assertSame('2526', $billing->financialYear(Carbon::create(2026, 3, 31)));
        $this->assertSame('2627', $billing->financialYear(Carbon::create(2026, 4, 1)));

        $this->assertSame('Rupees One Lakh Twenty Five Thousand Four Hundred Thirty and Fifty Paise Only', AmountInWords::inr(125430.50));
        $this->assertSame('Rupees Zero Only', AmountInWords::inr(0));
    }
}
