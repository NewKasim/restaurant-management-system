<?php

namespace Database\Seeders;

use App\Enums\ReservationStatus;
use App\Models\Customer;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReservationSeeder extends Seeder
{
    /** [days from today, time, phone, guests, table, occasion, notes] */
    public const BOOKINGS = [
        [0, '20:00', '9811111111', 4, 'T3', 'birthday', 'Cake at 9 PM'],
        [0, '21:00', '9822222222', 2, 'T1', null, 'Jain food'],
        [1, '13:30', '9844444444', 8, 'F2', 'family', 'High chair needed'],
        [1, '20:30', '9855555555', 6, 'G3', 'anniversary', null],
        [2, '19:30', '9866666666', 2, null, null, 'Table to be assigned'],
    ];

    public function run(): void
    {
        if (Reservation::exists()) {
            return;
        }

        $waiter = User::where('email', 'waiter@restaurant.test')->first();
        $counter = [];

        foreach (self::BOOKINGS as [$days, $time, $phone, $guests, $tableNo, $occasion, $notes]) {
            $customer = Customer::where('phone', $phone)->first();
            $at = today()->addDays($days)->setTimeFromTimeString($time);
            $key = $at->format('ymd');
            $counter[$key] = ($counter[$key] ?? 0) + 1;

            Reservation::create([
                'reservation_number' => 'RSV-'.$key.'-'.str_pad((string) $counter[$key], 2, '0', STR_PAD_LEFT),
                'customer_id' => $customer?->id,
                'customer_name' => $customer?->name ?? 'Guest',
                'customer_phone' => $phone,
                'guests' => $guests,
                'reserved_at' => $at,
                'duration_minutes' => (int) setting('reservation_duration_minutes', 90),
                'restaurant_table_id' => $tableNo ? RestaurantTable::where('number', $tableNo)->value('id') : null,
                'status' => ReservationStatus::Booked,
                'occasion' => $occasion,
                'notes' => $notes,
                'created_by' => $waiter?->id,
            ]);
        }
    }
}
