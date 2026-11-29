<?php

namespace Database\Seeders;

use App\Enums\StockMovementType;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    /**
     * Demo raw materials: name => [unit, opening stock, low level, cost per unit, supplier].
     * Mutton and Fresh Cream start below their low level so the alert is visible.
     */
    public const INGREDIENTS = [
        'Paneer' => ['kg', 8, 3, 380, 'Sharma Dairy'],
        'Chicken (boneless)' => ['kg', 12, 5, 260, 'Fresh Meat Mart'],
        'Chicken (curry cut)' => ['kg', 10, 4, 200, 'Fresh Meat Mart'],
        'Mutton' => ['kg', 2, 3, 750, 'Fresh Meat Mart'],
        'Eggs' => ['pcs', 120, 30, 6, 'Local supplier'],
        'Atta (wheat flour)' => ['kg', 25, 10, 38, 'Kirana Wholesale'],
        'Maida' => ['kg', 20, 8, 40, 'Kirana Wholesale'],
        'Basmati Rice' => ['kg', 30, 10, 110, 'Kirana Wholesale'],
        'Black Urad Dal' => ['kg', 8, 3, 130, 'Kirana Wholesale'],
        'Refined Oil' => ['l', 30, 10, 140, 'Kirana Wholesale'],
        'Butter' => ['kg', 5, 2, 520, 'Sharma Dairy'],
        'Fresh Cream' => ['l', 1, 2, 220, 'Sharma Dairy'],
        'Milk' => ['l', 20, 8, 60, 'Sharma Dairy'],
        'Curd' => ['kg', 8, 3, 70, 'Sharma Dairy'],
        'Onion' => ['kg', 40, 10, 35, 'Mandi Sabzi'],
        'Tomato' => ['kg', 30, 10, 30, 'Mandi Sabzi'],
        'Mixed Vegetables' => ['kg', 15, 5, 50, 'Mandi Sabzi'],
        'Ginger Garlic Paste' => ['kg', 4, 1.5, 150, 'Kirana Wholesale'],
        'Garam Masala' => ['kg', 2, 0.5, 600, 'Kirana Wholesale'],
        'Sugar' => ['kg', 15, 5, 45, 'Kirana Wholesale'],
        'Tea Leaves' => ['kg', 2, 0.5, 450, 'Kirana Wholesale'],
        'Coffee Powder' => ['kg', 1, 0.3, 900, 'Kirana Wholesale'],
    ];

    /**
     * Recipe per ONE portion: menu item => [ingredient => qty].
     */
    public const RECIPES = [
        'Paneer Tikka' => ['Paneer' => 0.2, 'Curd' => 0.05, 'Refined Oil' => 0.02, 'Garam Masala' => 0.005],
        'Chicken Tikka' => ['Chicken (boneless)' => 0.25, 'Curd' => 0.05, 'Refined Oil' => 0.02],
        'Chicken 65' => ['Chicken (boneless)' => 0.25, 'Maida' => 0.03, 'Refined Oil' => 0.08],
        'Egg Pakora' => ['Eggs' => 3, 'Maida' => 0.05, 'Refined Oil' => 0.08],
        'Paneer Butter Masala' => ['Paneer' => 0.2, 'Butter' => 0.03, 'Fresh Cream' => 0.03, 'Tomato' => 0.15, 'Onion' => 0.08],
        'Dal Makhani' => ['Black Urad Dal' => 0.1, 'Butter' => 0.03, 'Fresh Cream' => 0.03, 'Tomato' => 0.08],
        'Kadai Veg' => ['Mixed Vegetables' => 0.25, 'Onion' => 0.08, 'Tomato' => 0.08, 'Refined Oil' => 0.03],
        'Butter Chicken' => ['Chicken (boneless)' => 0.25, 'Butter' => 0.04, 'Fresh Cream' => 0.04, 'Tomato' => 0.15],
        'Mutton Rogan Josh' => ['Mutton' => 0.3, 'Onion' => 0.1, 'Curd' => 0.05, 'Refined Oil' => 0.04],
        'Egg Curry' => ['Eggs' => 2, 'Onion' => 0.1, 'Tomato' => 0.1, 'Refined Oil' => 0.03],
        'Tandoori Roti' => ['Atta (wheat flour)' => 0.06],
        'Butter Naan' => ['Maida' => 0.08, 'Butter' => 0.01],
        'Garlic Naan' => ['Maida' => 0.08, 'Butter' => 0.01, 'Ginger Garlic Paste' => 0.01],
        'Jeera Rice' => ['Basmati Rice' => 0.15, 'Refined Oil' => 0.01],
        'Veg Biryani' => ['Basmati Rice' => 0.18, 'Mixed Vegetables' => 0.12, 'Curd' => 0.05],
        'Chicken Dum Biryani' => ['Basmati Rice' => 0.18, 'Chicken (curry cut)' => 0.25, 'Onion' => 0.1, 'Curd' => 0.05],
        'Egg Biryani' => ['Basmati Rice' => 0.18, 'Eggs' => 2, 'Onion' => 0.08],
        'Masala Chai' => ['Milk' => 0.1, 'Tea Leaves' => 0.005, 'Sugar' => 0.01],
        'Sweet Lassi' => ['Curd' => 0.2, 'Sugar' => 0.03],
        'Cold Coffee' => ['Milk' => 0.25, 'Coffee Powder' => 0.008, 'Sugar' => 0.025],
    ];

    public function run(InventoryService $inventory): void
    {
        foreach (self::INGREDIENTS as $name => [$unit, $opening, $min, $cost, $supplier]) {
            $ingredient = Ingredient::firstOrCreate(['name' => $name], [
                'unit' => $unit,
                'current_stock' => 0,
                'min_stock' => $min,
                'cost_per_unit' => $cost,
                'supplier' => $supplier,
                'is_active' => true,
            ]);

            // Opening stock as a purchase entry, only on first seed
            if ($ingredient->wasRecentlyCreated) {
                $inventory->record($ingredient, null, StockMovementType::Purchase, $opening, $cost, 'Opening stock');
            }
        }

        $ids = Ingredient::pluck('id', 'name');

        foreach (self::RECIPES as $itemName => $lines) {
            $menuItem = MenuItem::where('name', $itemName)->first();
            if (! $menuItem || $menuItem->ingredients()->exists()) {
                continue;
            }

            $inventory->syncRecipe($menuItem, collect($lines)
                ->map(fn ($qty, $ingredient) => ['ingredient_id' => $ids[$ingredient], 'quantity' => $qty])
                ->values()
                ->all());
        }
    }
}
