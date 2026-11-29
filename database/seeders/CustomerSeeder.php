<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use App\Services\CustomerService;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /** phone => [name, opening points, notes] */
    public const CUSTOMERS = [
        '9811111111' => ['Rahul Sharma', 120, 'Prefers window table'],
        '9822222222' => ['Priya Patel', 60, 'Jain food, no onion garlic'],
        '9833333333' => ['Amit Verma', 0, null],
        '9844444444' => ['Sneha Iyer', 250, 'Regular for Sunday lunch'],
        '9855555555' => ['Mohammed Arif', 30, null],
        '9866666666' => ['Kavita Joshi', 0, 'Delivery: 3rd floor, ring bell twice'],
    ];

    public function run(CustomerService $customers): void
    {
        $owner = User::where('email', 'owner@restaurant.test')->first();

        foreach (self::CUSTOMERS as $phone => [$name, $points, $notes]) {
            $customer = Customer::firstOrCreate(['phone' => $phone], ['name' => $name, 'notes' => $notes]);

            if ($customer->wasRecentlyCreated && $points > 0 && $owner) {
                $customers->adjust($customer, $points, 'Opening balance (demo)', $owner);
            }
        }

        // One upcoming birthday so the reminder is visible in the demo
        Customer::where('phone', '9844444444')->update(['birthday' => now()->addDays(3)->subYears(30)->toDateString()]);
    }
}
