<?php

namespace Database\Seeders;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    /**
     * Demo Indian menu: category => [name, price, food_type, description].
     */
    public const MENU = [
        'Starters' => [
            ['Paneer Tikka', 240, 'veg', 'Cottage cheese marinated in spices, grilled in tandoor'],
            ['Veg Spring Roll', 160, 'veg', 'Crispy rolls stuffed with vegetables'],
            ['Chicken Tikka', 280, 'non_veg', 'Boneless chicken, tandoori masala'],
            ['Chicken 65', 260, 'non_veg', 'Spicy South Indian fried chicken'],
            ['Egg Pakora', 120, 'egg', 'Boiled egg fritters'],
        ],
        'Main Course' => [
            ['Paneer Butter Masala', 260, 'veg', 'Paneer in rich tomato butter gravy'],
            ['Dal Makhani', 200, 'veg', 'Slow cooked black lentils with cream'],
            ['Kadai Veg', 220, 'veg', null],
            ['Butter Chicken', 320, 'non_veg', 'Tandoori chicken in makhani gravy'],
            ['Mutton Rogan Josh', 380, 'non_veg', 'Kashmiri style mutton curry'],
            ['Egg Curry', 180, 'egg', null],
        ],
        'Breads' => [
            ['Tandoori Roti', 25, 'veg', null],
            ['Butter Naan', 50, 'veg', null],
            ['Garlic Naan', 70, 'veg', null],
            ['Lachha Paratha', 60, 'veg', null],
        ],
        'Rice & Biryani' => [
            ['Jeera Rice', 140, 'veg', null],
            ['Veg Biryani', 220, 'veg', 'Served with raita'],
            ['Chicken Dum Biryani', 300, 'non_veg', 'Hyderabadi style, served with raita'],
            ['Egg Biryani', 240, 'egg', null],
        ],
        'Beverages' => [
            ['Masala Chai', 30, 'veg', null],
            ['Sweet Lassi', 80, 'veg', null],
            ['Fresh Lime Soda', 70, 'veg', null],
            ['Cold Coffee', 110, 'veg', null],
        ],
        'Desserts' => [
            ['Gulab Jamun (2 pcs)', 80, 'veg', null],
            ['Rasmalai (2 pcs)', 110, 'veg', null],
            ['Gajar Halwa', 120, 'veg', 'Seasonal'],
        ],
    ];

    public function run(): void
    {
        $categoryOrder = 0;

        foreach (self::MENU as $categoryName => $items) {
            $category = MenuCategory::updateOrCreate(
                ['name' => $categoryName],
                ['sort_order' => ++$categoryOrder, 'is_active' => true],
            );

            foreach ($items as $index => [$name, $price, $type, $description]) {
                MenuItem::updateOrCreate(
                    ['menu_category_id' => $category->id, 'name' => $name],
                    [
                        'price' => $price,
                        'food_type' => $type,
                        'description' => $description,
                        'is_available' => true,
                        'sort_order' => $index + 1,
                    ],
                );
            }
        }
    }
}
