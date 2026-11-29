<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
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

    protected function at(string $datetime): void
    {
        Carbon::setTestNow(Carbon::parse($datetime, config('app.timezone')));
    }

    protected function record(User $user): Attendance
    {
        return Attendance::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    public function test_access_by_role(): void
    {
        foreach (['owner', 'manager'] as $role) {
            foreach (['/staff', '/staff/create', '/staff/attendance', '/staff/attendance/report', '/staff/shifts'] as $url) {
                $this->actingAs($this->user($role))->get($url)->assertOk();
            }
        }
        foreach (['waiter', 'kitchen', 'cashier'] as $role) {
            foreach (['/staff', '/staff/attendance', '/staff/attendance/report', '/staff/shifts'] as $url) {
                $this->actingAs($this->user($role))->get($url)->assertForbidden();
            }
            // Everyone has their own attendance page + clock card on dashboard
            $this->actingAs($this->user($role))->get('/my-attendance')->assertOk()->assertSee('Clock in');
            $this->actingAs($this->user($role))->get('/dashboard')->assertOk()->assertSee('My attendance');
        }
    }

    public function test_clock_in_on_time_and_clock_out_with_overtime(): void
    {
        $chef = $this->user('kitchen'); // Morning 08:00-16:00, grace 10

        $this->at('2026-11-20 08:08');
        $this->actingAs($chef)->post('/my-attendance/clock-in')->assertSessionHasNoErrors();
        $this->assertSame(AttendanceStatus::Present, $this->record($chef)->status);
        $this->assertSame(0, $this->record($chef)->late_minutes);
        $this->actingAs($chef)->get('/my-attendance')->assertSee('Clock out');

        $this->at('2026-11-20 16:33');
        $this->actingAs($chef)->post('/my-attendance/clock-out')->assertSessionHasNoErrors();

        $r = $this->record($chef);
        $this->assertSame(505, $r->worked_minutes);
        $this->assertSame(25, $r->overtime_minutes);
        $this->assertSame(AttendanceStatus::Present, $r->status);

        // Only one attendance per day
        $this->actingAs($chef)->post('/my-attendance/clock-in')->assertSessionHasErrors('attendance');
    }

    public function test_late_and_half_day(): void
    {
        $chef = $this->user('kitchen');

        $this->at('2026-11-20 08:20');
        $this->actingAs($chef)->post('/my-attendance/clock-in');
        $this->assertSame(AttendanceStatus::Late, $this->record($chef)->status);
        $this->assertSame(20, $this->record($chef)->late_minutes);

        $this->actingAs($chef)->post('/my-attendance/clock-in')->assertSessionHasErrors('attendance');

        $this->at('2026-11-20 10:00');
        $this->actingAs($chef)->post('/my-attendance/clock-out');
        $this->assertSame(AttendanceStatus::HalfDay, $this->record($chef)->status);
        $this->assertSame(100, $this->record($chef)->worked_minutes);

        $this->actingAs($chef)->post('/my-attendance/clock-out')->assertSessionHasErrors('attendance');
    }

    public function test_night_shift_clock_out_after_midnight(): void
    {
        $waiter = $this->user('waiter'); // Evening 16:00-00:00

        $this->at('2026-11-20 15:58');
        $this->actingAs($waiter)->post('/my-attendance/clock-in');

        $this->at('2026-11-21 00:45');
        $this->actingAs($waiter)->post('/my-attendance/clock-out')->assertSessionHasNoErrors();

        $r = $this->record($waiter);
        $this->assertSame('2026-11-20', $r->date->toDateString());
        $this->assertSame(527, $r->worked_minutes);
        $this->assertSame(47, $r->overtime_minutes);
        $this->assertSame(1, Attendance::count());
    }

    public function test_manager_marks_and_corrects_attendance(): void
    {
        $manager = $this->user('manager');
        $cashier = $this->user('cashier'); // General 10:00-18:00, grace 15

        $this->at('2026-11-20 12:00');
        $mark = fn (array $data) => $this->actingAs($manager)->post('/staff/attendance', $data + ['user_id' => $cashier->id, 'date' => '2026-11-19']);

        $mark(['status' => 'absent'])->assertSessionHasNoErrors();
        $this->assertSame(AttendanceStatus::Absent, $this->record($cashier)->status);

        // Correct to present 10:30-19:00 -> late 30, OT 30
        $mark(['status' => 'present', 'clock_in' => '10:30', 'clock_out' => '19:00', 'notes' => 'Forgot to clock in'])->assertSessionHasNoErrors();
        $r = $this->record($cashier);
        $this->assertSame(AttendanceStatus::Late, $r->status);
        $this->assertSame(30, $r->late_minutes);
        $this->assertSame(510, $r->worked_minutes);
        $this->assertSame(30, $r->overtime_minutes);
        $this->assertSame($manager->id, $r->marked_by);
        $this->assertSame(1, Attendance::count());

        // Validation: present needs in time, no future dates
        $mark(['status' => 'present'])->assertSessionHasErrors('clock_in');
        $this->actingAs($manager)->post('/staff/attendance', ['user_id' => $cashier->id, 'date' => '2026-11-25', 'status' => 'leave'])->assertSessionHasErrors('date');

        // Manager cannot mark own attendance; owner can mark manager
        $this->actingAs($manager)->post('/staff/attendance', ['user_id' => $manager->id, 'date' => '2026-11-19', 'status' => 'leave'])->assertForbidden();
        $this->actingAs($this->user('owner'))->post('/staff/attendance', ['user_id' => $manager->id, 'date' => '2026-11-19', 'status' => 'leave'])->assertSessionHasNoErrors();

        // Waiter cannot mark anyone
        $this->actingAs($this->user('waiter'))->post('/staff/attendance', ['user_id' => $cashier->id, 'date' => '2026-11-19', 'status' => 'absent'])->assertForbidden();

        // Staff on leave today cannot clock in
        $mark(['status' => 'leave', 'date' => '2026-11-20'])->assertSessionHasNoErrors();
        $this->actingAs($cashier)->post('/my-attendance/clock-in')->assertSessionHasErrors('attendance');

        $this->actingAs($manager)->get('/staff/attendance?date=2026-11-19')->assertOk()->assertSee('Forgot to clock in')->assertSee('late 30m', false);
    }

    public function test_monthly_report(): void
    {
        $chef = $this->user('kitchen');
        $manager = $this->user('manager');
        $this->at('2026-11-20 20:00');

        foreach ([['2026-11-17', 'present', '08:00', '16:00'], ['2026-11-18', 'present', '08:30', '16:00'], ['2026-11-19', 'absent', null, null]] as [$date, $status, $in, $out]) {
            $this->actingAs($manager)->post('/staff/attendance', ['user_id' => $chef->id, 'date' => $date, 'status' => $status, 'clock_in' => $in, 'clock_out' => $out])->assertSessionHasNoErrors();
        }

        $this->actingAs($manager)->get('/staff/attendance/report?month=2026-11')
            ->assertOk()
            ->assertSee('Suresh Chef')
            ->assertSee('15h 30m')  // 480 + 450 minutes
            ->assertSee('30 min');  // late total
    }

    public function test_staff_create_and_edit_rules(): void
    {
        $manager = $this->user('manager');
        $shift = Shift::where('name', 'Evening')->first();

        $this->actingAs($manager)->post('/staff', [
            'name' => 'Rahul Waiter', 'email' => 'rahul@restaurant.test', 'phone' => '98765 00099', 'role' => 'waiter',
            'shift_id' => $shift->id, 'password' => 'secret123', 'password_confirmation' => 'secret123', 'is_active' => 1,
        ])->assertRedirect('/staff')->assertSessionHasNoErrors();

        $rahul = User::where('email', 'rahul@restaurant.test')->firstOrFail();
        $this->assertTrue($rahul->hasRole('waiter'));
        $this->assertSame('9876500099', $rahul->phone);
        $this->post('/logout');
        $this->post('/login', ['email' => 'rahul@restaurant.test', 'password' => 'secret123'])->assertRedirect('/dashboard');
        $this->post('/logout');

        // Manager cannot create a manager / owner, nor edit owner
        $this->actingAs($manager)->post('/staff', [
            'name' => 'X', 'email' => 'x@restaurant.test', 'role' => 'manager', 'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors('role');
        $owner = $this->user('owner');
        $this->actingAs($manager)->get("/staff/{$owner->id}/edit")->assertForbidden();

        // Edit without password keeps old password
        $this->actingAs($manager)->put("/staff/{$rahul->id}", [
            'name' => 'Rahul K', 'email' => 'rahul@restaurant.test', 'role' => 'cashier', 'is_active' => 0,
        ])->assertSessionHasNoErrors();
        $rahul->refresh();
        $this->assertSame('Rahul K', $rahul->name);
        $this->assertTrue($rahul->hasRole('cashier'));
        $this->assertFalse($rahul->is_active);

        // Owner cannot deactivate self or change own role
        $this->actingAs($owner)->put("/staff/{$owner->id}", [
            'name' => $owner->name, 'email' => $owner->email, 'role' => 'manager', 'is_active' => 0,
        ])->assertSessionHasErrors(['role', 'is_active']);

        // Waiter has no access
        $this->actingAs($this->user('waiter'))->get('/staff/create')->assertForbidden();
    }

    public function test_shift_crud_and_delete_rule(): void
    {
        $manager = $this->user('manager');

        $this->actingAs($manager)->post('/staff/shifts', [
            'name' => 'Night', 'start_time' => '22:00', 'end_time' => '06:00', 'grace_minutes' => 5, 'half_day_minutes' => 240, 'is_active' => 1,
        ])->assertRedirect('/staff/shifts');
        $night = Shift::where('name', 'Night')->firstOrFail();
        $this->assertSame(480, $night->durationMinutes());

        $this->actingAs($manager)->post('/staff/shifts', ['name' => 'Bad', 'start_time' => '10:00', 'end_time' => '10:00', 'grace_minutes' => 5, 'half_day_minutes' => 240])
            ->assertSessionHasErrors('end_time');

        // Shift with staff cannot be deleted
        $morning = Shift::where('name', 'Morning')->first();
        $this->actingAs($manager)->delete("/staff/shifts/{$morning->id}")->assertSessionHas('error');
        $this->assertModelExists($morning);

        $this->actingAs($manager)->delete("/staff/shifts/{$night->id}")->assertRedirect('/staff/shifts');
        $this->assertModelMissing($night);

        $this->actingAs($this->user('cashier'))->post('/staff/shifts', ['name' => 'X'])->assertForbidden();
    }
}
