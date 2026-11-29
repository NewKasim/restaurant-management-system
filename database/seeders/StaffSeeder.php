<?php

namespace Database\Seeders;

use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Seeder;

class StaffSeeder extends Seeder
{
    /** name => [start, end, grace minutes, half day below minutes] */
    public const SHIFTS = [
        'Morning' => ['08:00', '16:00', 10, 240],
        'General' => ['10:00', '18:00', 15, 240],
        'Evening' => ['16:00', '00:00', 10, 240],
    ];

    /** Demo user email => [shift, designation] */
    public const ASSIGNMENTS = [
        'owner@restaurant.test' => [null, 'Owner'],
        'manager@restaurant.test' => ['General', 'Restaurant Manager'],
        'waiter@restaurant.test' => ['Evening', 'Captain'],
        'kitchen@restaurant.test' => ['Morning', 'Head Chef'],
        'cashier@restaurant.test' => ['General', 'Cashier'],
    ];

    public function run(): void
    {
        foreach (self::SHIFTS as $name => [$start, $end, $grace, $halfDay]) {
            Shift::firstOrCreate(['name' => $name], [
                'start_time' => $start,
                'end_time' => $end,
                'grace_minutes' => $grace,
                'half_day_minutes' => $halfDay,
                'is_active' => true,
            ]);
        }

        $shiftIds = Shift::pluck('id', 'name');

        foreach (self::ASSIGNMENTS as $email => [$shift, $designation]) {
            User::where('email', $email)->whereNull('shift_id')->update([
                'shift_id' => $shift ? $shiftIds[$shift] : null,
                'designation' => $designation,
                'joining_date' => now()->subMonths(6)->startOfMonth()->toDateString(),
            ]);
        }
    }
}
