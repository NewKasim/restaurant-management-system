<?php

namespace Tests\Feature;

use App\Enums\TableStatus;
use App\Models\RestaurantTable;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableTest extends TestCase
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

    protected function table(string $number): RestaurantTable
    {
        return RestaurantTable::where('number', $number)->firstOrFail();
    }

    public function test_floor_view_for_allowed_roles(): void
    {
        foreach (['owner', 'manager', 'waiter'] as $role) {
            $this->actingAs($this->user($role))->get('/tables')->assertOk()->assertSee('T1')->assertSee('Garden');
        }

        foreach (['kitchen', 'cashier'] as $role) {
            $this->actingAs($this->user($role))->get('/tables')->assertForbidden();
        }
    }

    public function test_filters_by_area_and_status(): void
    {
        $this->table('G2')->update(['status' => 'occupied']);

        $this->actingAs($this->user('waiter'))
            ->get('/tables?area=Garden&status=occupied')
            ->assertOk()
            ->assertSee('G2')
            ->assertDontSee('>G1<', false)
            ->assertDontSee('>T1<', false);
    }

    public function test_waiter_can_change_status_but_not_configure(): void
    {
        $waiter = $this->user('waiter');
        $t1 = $this->table('T1');

        $this->actingAs($waiter)->patch("/tables/{$t1->id}/status", ['status' => 'occupied'])->assertRedirect();
        $t1->refresh();
        $this->assertSame(TableStatus::Occupied, $t1->status);
        $this->assertNotNull($t1->status_changed_at);

        $this->actingAs($waiter)->patch("/tables/{$t1->id}/status", ['status' => 'dirty'])->assertSessionHasErrors('status');

        $this->actingAs($waiter)->get('/tables/create')->assertForbidden();
        $this->actingAs($waiter)->post('/tables', ['number' => 'X1', 'capacity' => 2])->assertForbidden();
        $this->actingAs($waiter)->get("/tables/{$t1->id}/edit")->assertForbidden();
        $this->actingAs($waiter)->delete("/tables/{$t1->id}")->assertForbidden();
    }

    public function test_waiter_does_not_see_inactive_tables(): void
    {
        $this->table('F2')->update(['is_active' => false]);

        $this->actingAs($this->user('waiter'))->get('/tables')->assertDontSee('>F2<', false);
        $this->actingAs($this->user('manager'))->get('/tables')->assertSee('F2');
        $this->actingAs($this->user('waiter'))->patch('/tables/'.$this->table('F2')->id.'/status', ['status' => 'occupied'])->assertForbidden();
    }

    public function test_manager_can_create_update_and_delete_table(): void
    {
        $manager = $this->user('manager');

        $this->actingAs($manager)->post('/tables', ['number' => 'r1', 'capacity' => 4, 'area' => 'Rooftop', 'is_active' => '1'])
            ->assertRedirect('/tables')->assertSessionHasNoErrors();
        $table = $this->table('R1'); // number upper-cased
        $this->assertSame(TableStatus::Free, $table->status);

        $this->actingAs($manager)->put("/tables/{$table->id}", ['number' => 'R1', 'capacity' => 6, 'area' => 'Rooftop', 'is_active' => '1'])
            ->assertRedirect('/tables');
        $this->assertSame(6, $table->fresh()->capacity);

        $this->actingAs($manager)->delete("/tables/{$table->id}")->assertRedirect('/tables');
        $this->assertModelMissing($table);
    }

    public function test_validation_and_occupied_table_cannot_be_deleted(): void
    {
        $owner = $this->user('owner');

        $this->actingAs($owner)->post('/tables', ['number' => 'T1', 'capacity' => 0])
            ->assertSessionHasErrors(['number', 'capacity']);
        $this->actingAs($owner)->post('/tables', ['number' => 'T 9!', 'capacity' => 2])
            ->assertSessionHasErrors(['number']);

        $t3 = $this->table('T3');
        $t3->update(['status' => 'occupied']);
        $this->actingAs($owner)->delete("/tables/{$t3->id}")->assertSessionHas('error');
        $this->assertModelExists($t3);
    }
}
