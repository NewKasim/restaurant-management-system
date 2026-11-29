<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    /**
     * One demo login per role. Password for all: "password".
     */
    public const USERS = [
        ['name' => 'Ravi Owner', 'email' => 'owner@restaurant.test', 'phone' => '9876500001', 'role' => Role::Owner],
        ['name' => 'Meera Manager', 'email' => 'manager@restaurant.test', 'phone' => '9876500002', 'role' => Role::Manager],
        ['name' => 'Aman Waiter', 'email' => 'waiter@restaurant.test', 'phone' => '9876500003', 'role' => Role::Waiter],
        ['name' => 'Suresh Chef', 'email' => 'kitchen@restaurant.test', 'phone' => '9876500004', 'role' => Role::Kitchen],
        ['name' => 'Pooja Cashier', 'email' => 'cashier@restaurant.test', 'phone' => '9876500005', 'role' => Role::Cashier],
    ];

    public function run(): void
    {
        foreach (self::USERS as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'password' => 'password',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );

            $user->syncRoles([$data['role']->value]);
        }
    }
}
