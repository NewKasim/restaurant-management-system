<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Enums\TableStatus;
use App\Models\Invoice;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Services\UpiService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        // Butter Chicken 320 + Butter Naan 50 x 2 = 420 + 5% GST = 441
        $this->actingAs($this->user('waiter'))->post('/orders', [
            'type' => 'dine_in',
            'restaurant_table_id' => $this->table()->id,
            'items' => [
                ['menu_item_id' => MenuItem::where('name', 'Butter Chicken')->value('id'), 'quantity' => 1],
                ['menu_item_id' => MenuItem::where('name', 'Butter Naan')->value('id'), 'quantity' => 2],
            ],
        ]);
        $this->order = Order::firstOrFail();
    }

    protected function user(string $role): User
    {
        return User::where('email', "{$role}@restaurant.test")->firstOrFail();
    }

    protected function table(): RestaurantTable
    {
        return RestaurantTable::where('number', 'T6')->firstOrFail();
    }

    protected function billOrder(array $data = ['split_mode' => 'none']): void
    {
        $this->actingAs($this->user('cashier'))->post("/orders/{$this->order->id}/bill", $data)->assertSessionHasNoErrors();
    }

    protected function pay(Invoice $invoice, array $data, string $role = 'cashier')
    {
        return $this->actingAs($this->user($role))->post("/invoices/{$invoice->id}/payments", $data);
    }

    public function test_cash_payment_with_change_completes_order_and_frees_table(): void
    {
        $this->billOrder();
        $invoice = Invoice::firstOrFail();
        $this->assertSame('441.00', $invoice->grand_total);

        $this->actingAs($this->user('cashier'))->get("/invoices/{$invoice->id}/pay")->assertOk()
            ->assertSee('Payment received')->assertSee('spicegarden@okicici')->assertSee('<svg', false);

        $this->pay($invoice, ['method' => 'cash', 'amount' => '441', 'tendered_amount' => '500'])
            ->assertRedirect("/orders/{$this->order->id}")
            ->assertSessionHas('status', fn ($m) => str_contains($m, 'Return change: ₹59.00') && str_contains($m, 'table is free'));

        $payment = Payment::firstOrFail();
        $this->assertSame('59.00', $payment->change_amount);
        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertNotNull($invoice->paid_at);
        $this->assertSame(OrderStatus::Completed, $this->order->fresh()->status);
        $this->assertSame(TableStatus::Free, $this->table()->status);
    }

    public function test_partial_mixed_payment_upi_then_card(): void
    {
        $this->billOrder();
        $invoice = Invoice::first();

        $this->pay($invoice, ['method' => 'upi', 'amount' => '200', 'reference' => '432198765432'])
            ->assertRedirect("/invoices/{$invoice->id}/pay");
        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Partial, $invoice->status);
        $this->assertSame(241.0, $invoice->balance());
        $this->assertSame(OrderStatus::Billed, $this->order->fresh()->status);
        $this->assertSame(TableStatus::Occupied, $this->table()->status);

        // more than balance is rejected
        $this->pay($invoice, ['method' => 'card', 'amount' => '300'])->assertSessionHasErrors('amount');

        $this->pay($invoice, ['method' => 'card', 'amount' => '241', 'reference' => '4321 APR778'])->assertSessionHasNoErrors();
        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
        $this->assertSame(OrderStatus::Completed, $this->order->fresh()->status);

        // Bill now shows payment split
        $this->actingAs($this->user('cashier'))->get("/invoices/{$invoice->id}")->assertSee('UPI ₹200.00')->assertSee('Card ₹241.00')->assertSee('PAID');

        // Paid bill cannot take more payment
        $this->pay($invoice, ['method' => 'cash', 'amount' => '1'])->assertForbidden();
    }

    public function test_split_bills_order_completes_only_when_all_paid(): void
    {
        $this->billOrder(['split_mode' => 'equal', 'split_count' => 2]);
        [$a, $b] = Invoice::orderBy('split_no')->get();

        $this->pay($a, ['method' => 'cash', 'amount' => $a->grand_total]);
        $this->assertSame(OrderStatus::Billed, $this->order->fresh()->status);

        $this->pay($b, ['method' => 'upi', 'amount' => $b->grand_total]);
        $this->assertSame(OrderStatus::Completed, $this->order->fresh()->status);
    }

    public function test_validation_rules(): void
    {
        $this->billOrder();
        $invoice = Invoice::first();

        $this->pay($invoice, ['method' => 'cheque', 'amount' => '10'])->assertSessionHasErrors('method');
        $this->pay($invoice, ['method' => 'cash', 'amount' => '0'])->assertSessionHasErrors('amount');
        $this->pay($invoice, ['method' => 'cash', 'amount' => '441', 'tendered_amount' => '400'])->assertSessionHasErrors('tendered_amount');
        $this->pay($invoice, ['method' => 'upi', 'amount' => '10', 'reference' => '<script>'])->assertSessionHasErrors('reference');
        $this->assertSame(0, Payment::count());
    }

    public function test_access_rules(): void
    {
        $this->billOrder();
        $invoice = Invoice::first();

        foreach (['waiter', 'kitchen'] as $role) {
            $this->actingAs($this->user($role))->get("/invoices/{$invoice->id}/pay")->assertForbidden();
            $this->pay($invoice, ['method' => 'cash', 'amount' => '10'], $role)->assertForbidden();
            $this->actingAs($this->user($role))->get('/payments')->assertForbidden();
        }

        $this->pay($invoice, ['method' => 'cash', 'amount' => '441'], 'manager')->assertSessionHasNoErrors();
        $this->actingAs($this->user('cashier'))->get('/payments')->assertOk()->assertSee('₹441.00');
    }

    public function test_void_payment_and_bill_rules(): void
    {
        $this->billOrder();
        $invoice = Invoice::first();
        $this->pay($invoice, ['method' => 'cash', 'amount' => '100']);
        $payment = Payment::first();

        // Bill with payment cannot be voided
        $this->actingAs($this->user('manager'))->post("/orders/{$this->order->id}/bill/void", ['void_reason' => 'Edit order'])
            ->assertSessionHasErrors('order');

        // Cashier cannot void payment; manager can (reason required)
        $this->actingAs($this->user('cashier'))->post("/payments/{$payment->id}/void", ['void_reason' => 'wrong'])->assertForbidden();
        $this->actingAs($this->user('manager'))->post("/payments/{$payment->id}/void", [])->assertSessionHasErrors('void_reason');
        $this->actingAs($this->user('manager'))->post("/payments/{$payment->id}/void", ['void_reason' => 'Entered twice'])->assertRedirect();

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);
        $this->assertSame('0.00', $invoice->paid_amount);

        // Now the bill can be voided
        $this->actingAs($this->user('manager'))->post("/orders/{$this->order->id}/bill/void", ['void_reason' => 'Edit order'])
            ->assertSessionHasNoErrors();

        // Payments summary ignores voided payment
        $this->actingAs($this->user('cashier'))->get('/payments')->assertOk()->assertSee('Void');
    }

    public function test_completed_order_payment_cannot_be_voided(): void
    {
        $this->billOrder();
        $invoice = Invoice::first();
        $this->pay($invoice, ['method' => 'cash', 'amount' => '441']);

        $this->actingAs($this->user('manager'))->post('/payments/'.Payment::first()->id.'/void', ['void_reason' => 'test'])->assertForbidden();
    }

    public function test_upi_qr_and_settings_validation(): void
    {
        $this->billOrder();
        $invoice = Invoice::first();

        $this->actingAs($this->user('cashier'))->get("/invoices/{$invoice->id}/upi-qr?amount=100")
            ->assertOk()->assertHeader('content-type', 'image/svg+xml');

        $link = app(UpiService::class)->link(441, 'Bill X', 'INV/2627/0001');
        $this->assertStringStartsWith('upi://pay?pa=spicegarden%40okicici&pn=Spice%20Garden&am=441.00&cu=INR', $link);
        $this->assertStringContainsString('tr=INV26270001', $link);

        $this->actingAs($this->user('owner'))->put('/settings', [
            'restaurant_name' => 'X', 'gst_rate' => 5, 'service_charge_rate' => 0, 'currency_symbol' => '₹',
            'invoice_prefix' => 'INV', 'upi_id' => 'not-a-vpa',
        ])->assertSessionHasErrors('upi_id');
    }
}
