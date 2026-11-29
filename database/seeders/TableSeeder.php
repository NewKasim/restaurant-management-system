<?php

namespace Database\Seeders;

use App\Models\RestaurantTable;
use Illuminate\Database\Seeder;

class TableSeeder extends Seeder
{
    /**
     * Demo floor: area => [number => capacity].
     */
    public const TABLES = [
        'AC Hall' => ['T1' => 2, 'T2' => 2, 'T3' => 4, 'T4' => 4, 'T5' => 4, 'T6' => 6, 'T7' => 6, 'T8' => 8],
        'Garden' => ['G1' => 4, 'G2' => 4, 'G3' => 6, 'G4' => 8],
        'Family Room' => ['F1' => 6, 'F2' => 10],
    ];

    public function run(): void
    {
        foreach (self::TABLES as $area => $tables) {
            $order = 0;
            foreach ($tables as $number => $capacity) {
                RestaurantTable::updateOrCreate(
                    ['number' => $number],
                    ['area' => $area, 'capacity' => $capacity, 'sort_order' => ++$order, 'is_active' => true],
                );
            }
        }
    }
}
