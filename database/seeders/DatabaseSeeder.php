<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            DemoUserSeeder::class,
            SettingSeeder::class,
            MenuSeeder::class,
            TableSeeder::class,
            InventorySeeder::class,
            StaffSeeder::class,
            CustomerSeeder::class,
            ReservationSeeder::class,
        ]);

        // Past sales for Reports / Dashboard demo (not needed in tests)
        if (! app()->runningUnitTests()) {
            $this->call(DemoSalesSeeder::class);
        }
    }
}
