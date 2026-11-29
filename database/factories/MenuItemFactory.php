<?php

namespace Database\Factories;

use App\Enums\FoodType;
use App\Models\MenuCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\MenuItem>
 */
class MenuItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'menu_category_id' => MenuCategory::factory(),
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 40, 600),
            'food_type' => fake()->randomElement(FoodType::cases()),
            'is_available' => true,
        ];
    }
}
