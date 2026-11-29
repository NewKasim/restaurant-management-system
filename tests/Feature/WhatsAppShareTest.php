<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Services\SettingService;
use App\Services\WhatsAppService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppShareTest extends TestCase
{
    use RefreshDatabase;

    protected Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        // T1: Butter Chicken 320 + 2 Butter Naan 100 = 420 -> 5% GST -> 441, for Rahul
        $this->actingAs($this->user('waiter'))->post('/orders', [
            'type' => 'dine_in',
            'restaurant_table_id' => RestaurantTable::where('number', 'T1')->value('id'),
            'customer_name' => 'Rahul Sharma',
            'customer_phone' => '9876543210',
            'items' => [
                ['menu_item_id' => MenuItem::where('name', 'Butter Chicken')->value('id'), 'quantity' => 1],
                ['menu_item_id' => MenuItem::where('name', 'Butter Naan')->value('id'), 'quantity' => 2],
            ],
        ])->assertSessionHasNoErrors();
        $order = Order::latest('id')->firstOrFail();
        $this->actingAs($this->user('cashier'))->post("/orders/{$order->id}/bill", ['split_mode' => 'none'])->assertSessionHasNoErrors();
        $this->invoice = Invoice::latest('id')->firstOrFail();
    }

    protected function user(string $role): User
    {
        return User::where('email', "{$role}@restaurant.test")->firstOrFail();
    }

    public function test_message_has_bill_details_and_pdf_link(): void
    {
        $text = app(WhatsAppService::class)->message($this->invoice);

        $this->assertStringContainsString('Hello Rahul Sharma', $text);
        $this->assertStringContainsString('*Bill '.$this->invoice->invoice_number.'*', $text);
        $this->assertStringContainsString('1 × Butter Chicken = ₹320.00', $text);
        $this->assertStringContainsString('2 × Butter Naan = ₹100.00', $text);
        $this->assertStringContainsString('CGST 2.5%: ₹10.50', $text);
        $this->assertStringContainsString('*Total: ₹441.00*', $text);
        $this->assertStringContainsString('*Payment due*', $text);
        $this->assertStringContainsString('/bill/'.$this->invoice->id.'?expires=', $text);

        // after payment
        $this->actingAs($this->user('cashier'))->post("/invoices/{$this->invoice->id}/payments", ['method' => 'upi', 'amount' => 441]);
        $this->assertStringContainsString('✅ Paid', app(WhatsAppService::class)->message($this->invoice->fresh()));
    }

    public function test_share_redirects_to_wa_me_and_is_logged(): void
    {
        $response = $this->actingAs($this->user('cashier'))
            ->get("/invoices/{$this->invoice->id}/whatsapp?phone=".urlencode('+91 98765-43210'));

        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/919876543210?text=', $location);
        $this->assertStringContainsString(rawurlencode('*Total: ₹441.00*'), $location);

        $this->invoice->refresh();
        $this->assertNotNull($this->invoice->whatsapp_shared_at);
        $this->assertSame('9876543210', $this->invoice->whatsapp_shared_to);

        // no phone: WhatsApp asks which chat
        $this->assertStringStartsWith('https://wa.me/?text=', $this->actingAs($this->user('waiter'))
            ->get("/invoices/{$this->invoice->id}/whatsapp")->headers->get('Location'));

        // bad number
        $this->actingAs($this->user('cashier'))->get("/invoices/{$this->invoice->id}/whatsapp?phone=12345")
            ->assertSessionHasErrors('phone');
    }

    public function test_who_can_share(): void
    {
        $this->actingAs($this->user('kitchen'))->get("/invoices/{$this->invoice->id}/whatsapp")->assertForbidden();

        $this->actingAs($this->user('cashier'))->get("/invoices/{$this->invoice->id}")->assertSee('WhatsApp');

        $this->actingAs($this->user('manager'))->post("/orders/{$this->invoice->order_id}/bill/void", ['void_reason' => 'Wrong items']);
        $this->actingAs($this->user('cashier'))->get("/invoices/{$this->invoice->id}/whatsapp")->assertForbidden();
    }

    public function test_guest_pdf_needs_valid_signed_link(): void
    {
        auth()->logout();
        $link = app(WhatsAppService::class)->pdfLink($this->invoice);

        $this->get($link)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/bill/'.$this->invoice->id)->assertForbidden();               // unsigned
        $this->get(str_replace('signature=', 'signature=0', $link))->assertForbidden();         // tampered

        $this->travel(8)->days();
        $this->get($link)->assertForbidden();                                     // expired (7 days)
    }

    public function test_link_can_be_disabled_in_settings(): void
    {
        app(SettingService::class)->setMany(['whatsapp_link_days' => '0']);

        $this->assertNull(app(WhatsAppService::class)->pdfLink($this->invoice));
        $this->assertStringNotContainsString('/bill/', app(WhatsAppService::class)->message($this->invoice));
    }
}
