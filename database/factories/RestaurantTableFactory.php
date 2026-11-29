<?php

namespace Database\Factories;

use App\Models\RestaurantTable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RestaurantTable>
 */
class RestaurantTableFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => 'T'.fake()->unique()->numberBetween(100, 999),
            'capacity' => fake()->randomElement([2, 4, 6, 8]),
            'area' => fake()->randomElement(['AC Hall', 'Garden']),
            'status' => 'free',
            'is_active' => true,
        ];
    }
}
