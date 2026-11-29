<?php

namespace Database\Factories;

use App\Models\Ingredient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ingredient>
 */
class IngredientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'unit' => 'kg',
            'current_stock' => 10,
            'min_stock' => 2,
            'cost_per_unit' => 100,
            'is_active' => true,
        ];
    }
}
