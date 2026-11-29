<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\TableStatus;
use App\Models\Customer;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Demo settings: duration 90 min, hold 60 min, grace 20 min, bookings 11:00 - 23:00.
 * "Now" is frozen at 2026-12-01 10:00 IST; seeded bookings are cleared.
 */
class ReservationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00', config('app.timezone')));
        $this->seed(DatabaseSeeder::class);
        Reservation::query()->delete();
        RestaurantTable::query()->update(['status' => TableStatus::Free]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function user(string $role): User
    {
        return User::where('email', "{$role}@restaurant.test")->firstOrFail();
    }

    protected function tableId(string $number): int
    {
        return RestaurantTable::where('number', $number)->value('id');
    }

    protected function book(array $data = [], string $role = 'waiter')
    {
        return $this->actingAs($this->user($role))->post('/reservations', $data + [
            'customer_name' => 'Rahul Sharma', 'customer_phone' => '9811111111', 'guests' => 4,
            'date' => '2026-12-01', 'time' => '20:00', 'restaurant_table_id' => $this->tableId('T3'),
        ]);
    }

    public function test_access_by_role(): void
    {
        foreach (['owner', 'manager', 'waiter'] as $role) {
            $this->actingAs($this->user($role))->get('/reservations')->assertOk();
            $this->actingAs($this->user($role))->get('/reservations/create')->assertOk();
        }
        foreach (['kitchen', 'cashier'] as $role) {
            $this->actingAs($this->user($role))->get('/reservations')->assertForbidden();
            $this->book([], $role)->assertForbidden();
        }
    }

    public function test_book_table_links_customer_and_numbers(): void
    {
        $this->book(['occasion' => 'birthday', 'notes' => 'Cake at 9'])->assertRedirect()->assertSessionHasNoErrors();

        $r = Reservation::firstOrFail();
        $this->assertSame('RSV-261201-01', $r->reservation_number);
        $this->assertSame(Customer::where('phone', '9811111111')->value('id'), $r->customer_id);
        $this->assertSame(90, $r->duration_minutes);
        $this->assertSame(ReservationStatus::Booked, $r->status);

        // Without a table, for a new customer
        $this->book(['customer_name' => 'Ankit', 'customer_phone' => '9000000002', 'guests' => 2, 'time' => '13:00', 'restaurant_table_id' => null])->assertSessionHasNoErrors();
        $this->assertSame('RSV-261201-02', Reservation::latest('id')->value('reservation_number'));
        $this->assertDatabaseHas('customers', ['phone' => '9000000002', 'name' => 'Ankit']);

        $this->actingAs($this->user('waiter'))->get('/reservations?date=2026-12-01')->assertSee('Rahul Sharma')->assertSee('Cake at 9')->assertSee('Ankit');
    }

    public function test_validation_clash_capacity_and_hours(): void
    {
        $this->book()->assertSessionHasNoErrors(); // T3 20:00 - 21:30

        // Overlap on same table
        $this->book(['customer_phone' => '9822222222', 'customer_name' => 'Priya', 'time' => '21:00'])->assertSessionHasErrors('restaurant_table_id');
        $this->book(['customer_phone' => '9822222222', 'customer_name' => 'Priya', 'time' => '19:00'])->assertSessionHasErrors('restaurant_table_id');
        // Back to back is fine
        $this->book(['customer_phone' => '9822222222', 'customer_name' => 'Priya', 'time' => '21:30'])->assertSessionHasNoErrors();
        $this->book(['customer_phone' => '9822222222', 'customer_name' => 'Priya', 'time' => '18:30'])->assertSessionHasNoErrors();

        // Capacity: T1 has 2 seats
        $this->book(['restaurant_table_id' => $this->tableId('T1'), 'guests' => 5])->assertSessionHasErrors('restaurant_table_id');
        // Past time, outside hours, bad phone
        $this->book(['time' => '09:00', 'restaurant_table_id' => null])->assertSessionHasErrors('reserved_at');
        $this->book(['time' => '23:30', 'restaurant_table_id' => null])->assertSessionHasErrors('reserved_at');
        $this->book(['date' => '2026-11-30', 'restaurant_table_id' => null])->assertSessionHasErrors('reserved_at');
        $this->book(['customer_phone' => '12345'])->assertSessionHasErrors('customer_phone');

        // Availability JSON marks T3 as booked at 20:30
        $res = $this->actingAs($this->user('waiter'))->getJson('/reservations/availability?date=2026-12-01&time=20:30&guests=4')->assertOk();
        $t3 = collect($res->json('tables'))->firstWhere('id', $this->tableId('T3'));
        $this->assertFalse($t3['available']);
        $t1 = collect($res->json('tables'))->firstWhere('id', $this->tableId('T1'));
        $this->assertSame('Only 2 seats', $t1['reason']);
    }

    public function test_table_shows_reserved_within_hold_window_and_released_on_cancel(): void
    {
        $this->book(['time' => '12:00'])->assertSessionHasNoErrors(); // 2 hours away
        $this->assertSame(TableStatus::Free, RestaurantTable::find($this->tableId('T3'))->status);

        Carbon::setTestNow(Carbon::parse('2026-12-01 11:15', config('app.timezone')));
        $this->actingAs($this->user('waiter'))->get('/tables')->assertOk()->assertSee('12:00 PM');
        $this->assertSame(TableStatus::Reserved, RestaurantTable::find($this->tableId('T3'))->status);

        $r = Reservation::firstOrFail();
        $this->actingAs($this->user('waiter'))->post("/reservations/{$r->id}/cancel", [])->assertSessionHasErrors('cancel_reason');
        $this->actingAs($this->user('waiter'))->post("/reservations/{$r->id}/cancel", ['cancel_reason' => 'Plan changed'])->assertSessionHasNoErrors();
        $this->assertSame(ReservationStatus::Cancelled, $r->fresh()->status);
        $this->assertSame(TableStatus::Free, RestaurantTable::find($this->tableId('T3'))->status);

        // Cannot edit a cancelled booking
        $this->actingAs($this->user('waiter'))->put("/reservations/{$r->id}", ['customer_name' => 'X', 'customer_phone' => '9811111111', 'guests' => 2, 'date' => '2026-12-01', 'time' => '13:00'])->assertForbidden();
    }

    public function test_seat_creates_order_and_marks_seated(): void
    {
        $this->book(['time' => '11:00'])->assertSessionHasNoErrors();
        $r = Reservation::firstOrFail();
        Carbon::setTestNow(Carbon::parse('2026-12-01 11:05', config('app.timezone')));

        $this->actingAs($this->user('waiter'))->get("/reservations/{$r->id}/seat")->assertRedirect("/orders/create?type=dine_in&reservation={$r->id}");
        $this->actingAs($this->user('waiter'))->get("/orders/create?type=dine_in&reservation={$r->id}")->assertOk()->assertSee($r->reservation_number)->assertSee('9811111111', false);

        $this->actingAs($this->user('waiter'))->post('/orders', [
            'type' => 'dine_in', 'restaurant_table_id' => $this->tableId('T3'), 'guests' => 4, 'reservation_id' => $r->id,
            'items' => [['menu_item_id' => MenuItem::where('name', 'Paneer Tikka')->value('id'), 'quantity' => 1]],
        ])->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $r->refresh();
        $this->assertSame(ReservationStatus::Seated, $r->status);
        $this->assertSame($order->id, $r->order_id);
        $this->assertSame($r->customer_id, $order->customer_id);
        $this->assertSame(TableStatus::Occupied, RestaurantTable::find($this->tableId('T3'))->status);

        // A seated reservation cannot be used again
        $this->actingAs($this->user('waiter'))->post('/orders', [
            'type' => 'dine_in', 'restaurant_table_id' => $this->tableId('T4'), 'reservation_id' => $r->id,
            'items' => [['menu_item_id' => MenuItem::where('name', 'Paneer Tikka')->value('id'), 'quantity' => 1]],
        ])->assertSessionHasErrors('reservation_id');
    }

    public function test_no_show_and_edit_move_table(): void
    {
        $this->book(['time' => '11:00'])->assertSessionHasNoErrors();
        $r = Reservation::firstOrFail();

        // Move to T4 at 11:30
        $this->actingAs($this->user('manager'))->put("/reservations/{$r->id}", [
            'customer_name' => 'Rahul Sharma', 'customer_phone' => '9811111111', 'guests' => 4,
            'date' => '2026-12-01', 'time' => '11:30', 'restaurant_table_id' => $this->tableId('T4'),
        ])->assertSessionHasNoErrors();
        $this->assertSame($this->tableId('T4'), $r->fresh()->restaurant_table_id);
        // Old table released; new one not yet inside the 60 min hold window (11:30 is 90 min away)
        $this->assertSame(TableStatus::Free, RestaurantTable::find($this->tableId('T3'))->status);
        $this->assertSame(TableStatus::Free, RestaurantTable::find($this->tableId('T4'))->status);

        Carbon::setTestNow(Carbon::parse('2026-12-01 12:00', config('app.timezone')));
        $this->actingAs($this->user('waiter'))->get('/reservations')->assertSee('Late by');
        $this->assertSame(TableStatus::Reserved, RestaurantTable::find($this->tableId('T4'))->status);
        $this->actingAs($this->user('waiter'))->post("/reservations/{$r->id}/no-show")->assertSessionHasNoErrors();
        $this->assertSame(ReservationStatus::NoShow, $r->fresh()->status);
        $this->assertSame(TableStatus::Free, RestaurantTable::find($this->tableId('T4'))->status);
    }

    public function test_dashboard_and_customer_profile_show_bookings(): void
    {
        $this->book()->assertSessionHasNoErrors();

        $this->actingAs($this->user('waiter'))->get('/dashboard')->assertSee("Today's reservations")->assertSee('08:00 PM');
        $this->actingAs($this->user('cashier'))->get('/dashboard')->assertDontSee("Today's reservations");
        $this->actingAs($this->user('manager'))->get('/customers/'.Customer::where('phone', '9811111111')->value('id'))->assertSee('01 Dec, 08:00 PM');
    }
}
