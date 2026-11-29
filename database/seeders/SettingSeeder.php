<?php

namespace Database\Seeders;

use App\Services\SettingService;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Demo restaurant profile (editable later from Settings screen).
     */
    public function run(SettingService $settings): void
    {
        $settings->setMany(array_merge(config('restaurant.defaults'), [
            'restaurant_name' => 'Spice Garden Restaurant',
            'tagline' => 'Pure taste of India',
            'phone' => '9876543210',
            'email' => 'hello@spicegarden.test',
            'address' => '12, MG Road, Near City Mall',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411001',
            'gstin' => '27ABCDE1234F1Z5',
            'fssai_number' => '11521999000123',
            'upi_id' => 'spicegarden@okicici',
            'upi_payee_name' => 'Spice Garden',
        ]));
    }
}
