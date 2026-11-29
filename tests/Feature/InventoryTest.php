<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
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

    protected function ingredient(string $name): Ingredient
    {
        return Ingredient::where('name', $name)->firstOrFail();
    }

    protected function stock(string $name): float
    {
        return (float) $this->ingredient($name)->current_stock;
    }

    public function test_access_by_role(): void
    {
        foreach (['owner', 'manager', 'kitchen'] as $role) {
            $this->actingAs($this->user($role))->get('/inventory/ingredients')->assertOk()->assertSee('Paneer');
            $this->actingAs($this->user($role))->get('/inventory/movements')->assertOk();
        }
        foreach (['waiter', 'cashier'] as $role) {
            $this->actingAs($this->user($role))->get('/inventory/ingredients')->assertForbidden();
            $this->actingAs($this->user($role))->get('/inventory/movements')->assertForbidden();
        }

        // Kitchen can view but not add / edit raw materials
        $this->actingAs($this->user('kitchen'))->get('/inventory/ingredients/create')->assertForbidden();
        $this->actingAs($this->user('kitchen'))->post('/inventory/ingredients', ['name' => 'Salt', 'unit' => 'kg', 'min_stock' => 1])->assertForbidden();
    }

    public function test_manager_creates_ingredient_with_opening_stock(): void
    {
        $this->actingAs($this->user('manager'))->post('/inventory/ingredients', [
            'name' => 'Salt', 'unit' => 'kg', 'min_stock' => 2, 'cost_per_unit' => 25, 'opening_stock' => 10, 'is_active' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $salt = $this->ingredient('Salt');
        $this->assertEquals(10, (float) $salt->current_stock);
        $this->assertDatabaseHas('stock_movements', ['ingredient_id' => $salt->id, 'type' => 'purchase', 'notes' => 'Opening stock']);

        // Duplicate name rejected
        $this->actingAs($this->user('manager'))->post('/inventory/ingredients', ['name' => 'Salt', 'unit' => 'kg', 'min_stock' => 1])
            ->assertSessionHasErrors('name');
    }

    public function test_purchase_usage_wastage_adjustment_keep_ledger_balanced(): void
    {
        $paneer = $this->ingredient('Paneer'); // seeded 8 kg
        $url = "/inventory/ingredients/{$paneer->id}/movements";

        $this->actingAs($this->user('manager'))->post($url, ['type' => 'purchase', 'quantity' => 5, 'unit_cost' => 400])->assertSessionHasNoErrors();
        $this->assertEquals(13, $this->stock('Paneer'));
        $this->assertEquals(400, (float) $paneer->fresh()->cost_per_unit);

        $this->actingAs($this->user('kitchen'))->post($url, ['type' => 'usage', 'quantity' => 1.5])->assertSessionHasNoErrors();
        $this->actingAs($this->user('kitchen'))->post($url, ['type' => 'wastage', 'quantity' => 0.5, 'notes' => 'Spoiled'])->assertSessionHasNoErrors();
        $this->assertEquals(11, $this->stock('Paneer'));

        // Physical count 10.25 kg -> adjustment of -0.75
        $this->actingAs($this->user('manager'))->post($url, ['type' => 'adjustment', 'quantity' => 10.25, 'notes' => 'Monthly count'])->assertSessionHasNoErrors();
        $this->assertEquals(10.25, $this->stock('Paneer'));
        $this->assertEquals(-0.75, (float) StockMovement::latest('id')->first()->quantity);

        $this->assertEquals($this->stock('Paneer'), round((float) $paneer->movements()->sum('quantity'), 3));
    }

    public function test_stock_entry_validation_and_role_rules(): void
    {
        $paneer = $this->ingredient('Paneer');
        $url = "/inventory/ingredients/{$paneer->id}/movements";

        // Cannot use more than in stock
        $this->actingAs($this->user('kitchen'))->post($url, ['type' => 'usage', 'quantity' => 100])->assertSessionHasErrors('quantity');
        // Wastage needs a reason
        $this->actingAs($this->user('kitchen'))->post($url, ['type' => 'wastage', 'quantity' => 1])->assertSessionHasErrors('notes');
        // Consumption is automatic only
        $this->actingAs($this->user('owner'))->post($url, ['type' => 'consumption', 'quantity' => 1])->assertForbidden();
        // Kitchen cannot purchase / adjust
        $this->actingAs($this->user('kitchen'))->post($url, ['type' => 'purchase', 'quantity' => 1])->assertForbidden();
        $this->actingAs($this->user('kitchen'))->post($url, ['type' => 'adjustment', 'quantity' => 1, 'notes' => 'x'])->assertForbidden();
        // Waiter has no inventory access
        $this->actingAs($this->user('waiter'))->post($url, ['type' => 'usage', 'quantity' => 1])->assertForbidden();

        $this->assertEquals(8, $this->stock('Paneer'));
    }

    public function test_low_stock_alert_on_dashboard_inventory_and_nav(): void
    {
        // Seeded: Mutton 2 < 3 and Fresh Cream 1 < 2
        $this->assertEquals(2, Ingredient::lowStock()->count());

        $this->actingAs($this->user('manager'))->get('/dashboard')->assertOk()->assertSee('Low stock alert')->assertSee('Mutton');
        $this->actingAs($this->user('kitchen'))->get('/inventory/ingredients?stock=low')
            ->assertOk()->assertSee('Fresh Cream')->assertDontSee('Basmati Rice');

        // Waiter does not see the alert
        $this->actingAs($this->user('waiter'))->get('/dashboard')->assertOk()->assertDontSee('Low stock alert');
    }

    public function test_recipe_is_deducted_once_when_kitchen_starts_preparing(): void
    {
        $this->actingAs($this->user('waiter'))->post('/orders', [
            'type' => 'dine_in',
            'restaurant_table_id' => RestaurantTable::where('number', 'T1')->value('id'),
            'items' => [
                ['menu_item_id' => MenuItem::where('name', 'Paneer Butter Masala')->value('id'), 'quantity' => 2],
            ],
        ])->assertSessionHasNoErrors();
        $order = Order::firstOrFail();

        // No deduction when order is placed
        $this->assertEquals(8, $this->stock('Paneer'));

        $kitchen = $this->user('kitchen');
        $this->actingAs($kitchen)->patch("/kitchen/orders/{$order->id}/batches/1", ['status' => 'preparing'])->assertSessionHasNoErrors();

        // 2 portions x 0.2 kg
        $this->assertEquals(7.6, $this->stock('Paneer'));
        $this->assertEquals(29.7, $this->stock('Tomato'));
        $this->assertDatabaseHas('stock_movements', ['type' => 'consumption', 'order_item_id' => $order->items->first()->id]);

        // Moving to ready / served does not deduct again
        $this->actingAs($kitchen)->patch("/kitchen/orders/{$order->id}/batches/1", ['status' => 'ready']);
        $this->actingAs($kitchen)->patch("/kitchen/orders/{$order->id}/batches/1", ['status' => 'served']);
        $this->assertEquals(7.6, $this->stock('Paneer'));
    }

    public function test_recipe_editor(): void
    {
        $item = MenuItem::where('name', 'Masala Chai')->firstOrFail();
        $milk = $this->ingredient('Milk');
        $sugar = $this->ingredient('Sugar');

        $this->actingAs($this->user('manager'))->get("/menu/items/{$item->id}/recipe")->assertOk()->assertSee('Tea Leaves');

        $this->actingAs($this->user('manager'))->put("/menu/items/{$item->id}/recipe", [
            'lines' => [
                ['ingredient_id' => $milk->id, 'quantity' => 0.12],
                ['ingredient_id' => $sugar->id, 'quantity' => 0.015],
                ['ingredient_id' => '', 'quantity' => ''], // empty row ignored
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertEquals(2, $item->ingredients()->count());
        $this->assertEquals(0.12, (float) $item->ingredients()->find($milk->id)->pivot->quantity);

        // Duplicate line rejected
        $this->actingAs($this->user('manager'))->put("/menu/items/{$item->id}/recipe", [
            'lines' => [['ingredient_id' => $milk->id, 'quantity' => 1], ['ingredient_id' => $milk->id, 'quantity' => 2]],
        ])->assertSessionHasErrors('lines.1.ingredient_id');

        // Kitchen / waiter cannot edit recipes
        $this->actingAs($this->user('kitchen'))->get("/menu/items/{$item->id}/recipe")->assertForbidden();
        $this->actingAs($this->user('waiter'))->put("/menu/items/{$item->id}/recipe", ['lines' => []])->assertForbidden();
    }

    public function test_ingredient_delete_rules_and_detail_page(): void
    {
        $paneer = $this->ingredient('Paneer');
        $this->actingAs($this->user('owner'))->get("/inventory/ingredients/{$paneer->id}")
            ->assertOk()->assertSee('Stock history')->assertSee('Opening stock')->assertSee('Paneer Tikka');

        // Has history -> cannot delete
        $this->actingAs($this->user('owner'))->delete("/inventory/ingredients/{$paneer->id}")->assertSessionHas('error');
        $this->assertModelExists($paneer);

        $unused = Ingredient::create(['name' => 'Saffron', 'unit' => 'g', 'min_stock' => 1, 'cost_per_unit' => 300]);
        $this->actingAs($this->user('kitchen'))->delete("/inventory/ingredients/{$unused->id}")->assertForbidden();
        $this->actingAs($this->user('owner'))->delete("/inventory/ingredients/{$unused->id}")->assertRedirect('/inventory/ingredients');
        $this->assertModelMissing($unused);
    }
}
