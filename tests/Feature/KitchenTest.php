<?php

namespace Tests\Feature;

use App\Enums\KotStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KitchenTest extends TestCase
{
    use RefreshDatabase;

    protected Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->actingAs($this->user('waiter'))->post('/orders', [
            'type' => 'dine_in',
            'restaurant_table_id' => RestaurantTable::where('number', 'T2')->value('id'),
            'items' => [
                ['menu_item_id' => $this->menuId('Dal Makhani'), 'quantity' => 1, 'notes' => 'no cream'],
                ['menu_item_id' => $this->menuId('Garlic Naan'), 'quantity' => 3],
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

    protected function batchUrl(int $batch = 1): string
    {
        return "/kitchen/orders/{$this->order->id}/batches/{$batch}";
    }

    public function test_kitchen_screen_shows_new_kot_in_pending(): void
    {
        $this->actingAs($this->user('kitchen'))
            ->get('/kitchen')
            ->assertOk()
            ->assertSee('Table T2')
            ->assertSee('KOT #1')
            ->assertSee('Garlic Naan')
            ->assertSee('no cream')
            ->assertSee('Start preparing');

        $this->actingAs($this->user('kitchen'))->get('/kitchen/board')->assertOk()->assertSee('Dal Makhani');
    }

    public function test_full_flow_pending_preparing_ready_served(): void
    {
        $kitchen = $this->user('kitchen');

        $this->actingAs($kitchen)->patch($this->batchUrl(), ['status' => 'preparing'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue($this->order->items->fresh()->every(fn ($i) => $i->kot_status === KotStatus::Preparing && $i->preparing_at));
        $this->actingAs($kitchen)->get('/kitchen')->assertSee('Mark ready');

        // Started items can no longer be cancelled by waiter
        $item = $this->order->items()->first();
        $this->actingAs($this->user('waiter'))->patch("/orders/{$this->order->id}/items/{$item->id}/cancel")->assertSessionHasErrors('item');

        $this->actingAs($kitchen)->patch($this->batchUrl(), ['status' => 'ready'])->assertSessionHasNoErrors();

        // Waiter sees it in "Ready to serve"
        $this->actingAs($this->user('waiter'))->get('/orders')->assertSee('Ready to serve')->assertSee('KOT #1');

        // Kitchen cannot mark served (floor action)
        $this->actingAs($kitchen)->patch($this->batchUrl(), ['status' => 'served'])->assertForbidden();

        $this->actingAs($this->user('waiter'))->patch($this->batchUrl(), ['status' => 'served'])->assertSessionHasNoErrors();
        $this->assertTrue($this->order->items->fresh()->every(fn ($i) => $i->kot_status === KotStatus::Served && $i->served_at));

        // Served ticket leaves the kitchen board
        $this->actingAs($kitchen)->get('/kitchen/board')->assertDontSee('Table T2');
    }

    public function test_status_cannot_skip_steps_or_go_back(): void
    {
        $kitchen = $this->user('kitchen');

        $this->actingAs($kitchen)->patch($this->batchUrl(), ['status' => 'ready'])->assertSessionHasErrors('status');
        $this->actingAs($kitchen)->patch($this->batchUrl(), ['status' => 'pending'])->assertSessionHasErrors('status');
        $this->actingAs($kitchen)->patch($this->batchUrl(), ['status' => 'burnt'])->assertSessionHasErrors('status');
        $this->actingAs($kitchen)->patch($this->batchUrl(99), ['status' => 'preparing'])->assertSessionHasErrors('status');
    }

    public function test_single_item_advance_and_new_batch_is_separate_kot(): void
    {
        $kitchen = $this->user('kitchen');
        $naan = $this->order->items()->where('item_name', 'Garlic Naan')->first();

        $this->actingAs($kitchen)->patch("/kitchen/items/{$naan->id}", ['status' => 'preparing'])->assertSessionHasNoErrors();
        $this->assertSame(KotStatus::Preparing, $naan->fresh()->kot_status);
        $this->assertSame(KotStatus::Pending, $this->order->items()->where('item_name', 'Dal Makhani')->first()->kot_status);

        // Waiter adds more items -> KOT #2
        $this->actingAs($this->user('waiter'))->post("/orders/{$this->order->id}/items", [
            'items' => [['menu_item_id' => $this->menuId('Masala Chai'), 'quantity' => 2]],
        ]);

        $this->actingAs($kitchen)->get('/kitchen')->assertSee('KOT #1')->assertSee('KOT #2')->assertSee('Masala Chai');
    }

    public function test_cancelled_order_disappears_and_cannot_be_updated(): void
    {
        $this->actingAs($this->user('manager'))->post("/orders/{$this->order->id}/cancel", ['cancel_reason' => 'Guest left']);

        $this->actingAs($this->user('kitchen'))->get('/kitchen/board')->assertDontSee('Table T2');
        $this->actingAs($this->user('kitchen'))->patch($this->batchUrl(), ['status' => 'preparing'])->assertSessionHasErrors('status');
    }

    public function test_access_rules(): void
    {
        foreach (['waiter', 'cashier'] as $role) {
            $this->actingAs($this->user($role))->get('/kitchen')->assertForbidden();
            $this->actingAs($this->user($role))->patch($this->batchUrl(), ['status' => 'preparing'])->assertForbidden();
        }

        foreach (['owner', 'manager', 'kitchen'] as $role) {
            $this->actingAs($this->user($role))->get('/kitchen')->assertOk();
        }

        // KOT print for kitchen and floor staff
        $this->actingAs($this->user('kitchen'))->get($this->batchUrl().'/print')->assertOk()->assertSee('KOT #1')->assertSee('no cream');
        $this->actingAs($this->user('waiter'))->get($this->batchUrl().'/print')->assertOk();
    }
}
