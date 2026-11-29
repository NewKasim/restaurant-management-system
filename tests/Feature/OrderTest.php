<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\TableStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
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

    protected function item(string $name): MenuItem
    {
        return MenuItem::where('name', $name)->firstOrFail();
    }

    protected function table(string $number): RestaurantTable
    {
        return RestaurantTable::where('number', $number)->firstOrFail();
    }

    /** @return array<string, mixed> */
    protected function dineInPayload(string $table = 'T1'): array
    {
        return [
            'type' => 'dine_in',
            'restaurant_table_id' => $this->table($table)->id,
            'guests' => 2,
            'items' => [
                ['menu_item_id' => $this->item('Paneer Tikka')->id, 'quantity' => 2, 'notes' => 'less spicy'],
                ['menu_item_id' => $this->item('Butter Naan')->id, 'quantity' => 4],
            ],
        ];
    }

    public function test_waiter_can_place_dine_in_order_and_table_gets_occupied(): void
    {
        $response = $this->actingAs($this->user('waiter'))->post('/orders', $this->dineInPayload());

        $order = Order::firstOrFail();
        $response->assertRedirect("/orders/{$order->id}");

        // 2 x 240 + 4 x 50 = 680
        $this->assertSame('680.00', $order->subtotal);
        $this->assertMatchesRegularExpression('/^ORD-\d{6}-0001$/', $order->order_number);
        $this->assertSame(TableStatus::Occupied, $this->table('T1')->status);
        $this->assertSame('less spicy', $order->items()->first()->notes);

        $this->get("/orders/{$order->id}")->assertOk()->assertSee('Paneer Tikka')->assertSee('680.00');
        $this->get('/tables')->assertSee($order->order_number);
    }

    public function test_price_comes_from_database_not_request(): void
    {
        $payload = $this->dineInPayload();
        $payload['items'][0]['price'] = 1; // ignored

        $this->actingAs($this->user('waiter'))->post('/orders', $payload);

        $this->assertSame('240.00', Order::first()->items()->first()->unit_price);
    }

    public function test_cannot_open_second_order_on_occupied_table(): void
    {
        $waiter = $this->user('waiter');
        $this->actingAs($waiter)->post('/orders', $this->dineInPayload());

        $this->actingAs($waiter)->post('/orders', $this->dineInPayload())->assertSessionHasErrors('restaurant_table_id');
        $this->assertSame(1, Order::count());

        // Floor link for that table opens the running order
        $this->actingAs($waiter)->get('/orders/create?table='.$this->table('T1')->id)
            ->assertRedirect('/orders/'.Order::first()->id);
    }

    public function test_takeaway_and_delivery_validation(): void
    {
        $cashier = $this->user('cashier');
        $items = [['menu_item_id' => $this->item('Veg Biryani')->id, 'quantity' => 1]];

        $this->actingAs($cashier)->post('/orders', ['type' => 'takeaway', 'items' => $items])
            ->assertSessionHasNoErrors();

        $this->actingAs($cashier)->post('/orders', ['type' => 'delivery', 'items' => $items])
            ->assertSessionHasErrors(['customer_name', 'customer_phone', 'delivery_address']);

        $this->actingAs($cashier)->post('/orders', [
            'type' => 'delivery', 'customer_name' => 'Rahul', 'customer_phone' => '9812345678',
            'delivery_address' => 'Flat 4, Kothrud, Pune', 'items' => $items,
        ])->assertSessionHasNoErrors();

        $this->actingAs($cashier)->post('/orders', ['type' => 'dine_in', 'items' => []])
            ->assertSessionHasErrors(['restaurant_table_id', 'items']);

        $this->assertSame(2, Order::count());
        $this->assertNull(Order::where('type', 'takeaway')->first()->restaurant_table_id);
    }

    public function test_unavailable_item_cannot_be_ordered(): void
    {
        $this->item('Butter Naan')->update(['is_available' => false]);

        $this->actingAs($this->user('waiter'))->post('/orders', $this->dineInPayload())->assertSessionHasErrors('items');
        $this->assertSame(0, Order::count());
        $this->assertSame(TableStatus::Free, $this->table('T1')->status);
    }

    public function test_add_items_creates_new_batch_and_cancel_item_updates_total(): void
    {
        $waiter = $this->user('waiter');
        $this->actingAs($waiter)->post('/orders', $this->dineInPayload());
        $order = Order::first();

        $this->actingAs($waiter)->post("/orders/{$order->id}/items", [
            'items' => [['menu_item_id' => $this->item('Sweet Lassi')->id, 'quantity' => 2]],
        ])->assertRedirect("/orders/{$order->id}");

        $order->refresh();
        $this->assertSame('840.00', $order->subtotal); // 680 + 160
        $this->assertSame(2, $order->items()->max('batch'));

        $naan = $order->items()->where('item_name', 'Butter Naan')->first();
        $this->actingAs($waiter)->patch("/orders/{$order->id}/items/{$naan->id}/cancel")->assertRedirect();
        $this->assertSame('640.00', $order->fresh()->subtotal);

        // Kitchen started an item -> cannot be cancelled
        $paneer = $order->items()->where('item_name', 'Paneer Tikka')->first();
        $paneer->update(['kot_status' => 'preparing']);
        $this->actingAs($waiter)->patch("/orders/{$order->id}/items/{$paneer->id}/cancel")->assertSessionHasErrors('item');
    }

    public function test_complete_frees_table_and_locks_order(): void
    {
        $this->actingAs($this->user('waiter'))->post('/orders', $this->dineInPayload());
        $order = Order::first();

        // Waiter cannot close the order (billing action) or cancel it
        $this->actingAs($this->user('waiter'))->post("/orders/{$order->id}/complete")->assertForbidden();
        $this->actingAs($this->user('waiter'))->post("/orders/{$order->id}/cancel", ['cancel_reason' => 'test'])->assertForbidden();

        // Table cannot be freed manually while order is running
        $this->actingAs($this->user('waiter'))->patch('/tables/'.$this->table('T1')->id.'/status', ['status' => 'free'])->assertSessionHas('error');

        // Complete needs a bill first
        $this->actingAs($this->user('cashier'))->post("/orders/{$order->id}/complete")->assertForbidden();
        $this->actingAs($this->user('cashier'))->post("/orders/{$order->id}/bill", ['split_mode' => 'none'])->assertRedirect();
        // Unpaid bill: manual complete not allowed; full payment completes the order automatically
        $this->actingAs($this->user('cashier'))->post("/orders/{$order->id}/complete")->assertForbidden();
        $invoice = $order->invoices()->first();
        $this->actingAs($this->user('cashier'))->post("/invoices/{$invoice->id}/payments", ['method' => 'cash', 'amount' => $invoice->grand_total])->assertRedirect();
        $order->refresh();
        $this->assertSame(OrderStatus::Completed, $order->status);
        $this->assertNotNull($order->completed_at);
        $this->assertSame(TableStatus::Free, $this->table('T1')->status);

        $this->actingAs($this->user('waiter'))->post("/orders/{$order->id}/items", [
            'items' => [['menu_item_id' => $this->item('Sweet Lassi')->id, 'quantity' => 1]],
        ])->assertForbidden();
    }

    public function test_manager_can_cancel_order_with_reason(): void
    {
        $this->actingAs($this->user('waiter'))->post('/orders', $this->dineInPayload('G2'));
        $order = Order::first();
        $manager = $this->user('manager');

        $this->actingAs($manager)->post("/orders/{$order->id}/cancel", [])->assertSessionHasErrors('cancel_reason');

        $this->actingAs($manager)->post("/orders/{$order->id}/cancel", ['cancel_reason' => 'Customer left'])->assertRedirect();
        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame('0.00', $order->subtotal);
        $this->assertSame(TableStatus::Free, $this->table('G2')->status);
    }

    public function test_kitchen_cannot_access_orders(): void
    {
        $this->actingAs($this->user('kitchen'))->get('/orders')->assertForbidden();
        $this->actingAs($this->user('kitchen'))->get('/orders/create')->assertForbidden();
    }

    public function test_orders_list_filters(): void
    {
        $waiter = $this->user('waiter');
        $this->actingAs($waiter)->post('/orders', $this->dineInPayload());
        $this->actingAs($waiter)->post('/orders', ['type' => 'takeaway', 'customer_name' => 'Priya',
            'items' => [['menu_item_id' => $this->item('Cold Coffee')->id, 'quantity' => 1]]]);

        $this->actingAs($waiter)->get('/orders')->assertOk()->assertSee('Table T1')->assertSee('Priya');
        $this->actingAs($waiter)->get('/orders?type=takeaway')->assertSee('Priya')->assertDontSee('Table T1');
        $this->actingAs($waiter)->get('/orders?search=Priya')->assertSee('Priya')->assertDontSee('Table T1');
    }
}
