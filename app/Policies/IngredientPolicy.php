<?php

namespace App\Policies;

use App\Enums\StockMovementType;
use App\Models\Ingredient;
use App\Models\User;

class IngredientPolicy
{
    /** Stock list, ledger, alerts: Owner, Manager, Kitchen. */
    public function viewAny(User $user): bool
    {
        return $user->can('manage inventory');
    }

    public function view(User $user, Ingredient $ingredient): bool
    {
        return $user->can('manage inventory');
    }

    /** Add / edit raw materials: Owner, Manager. */
    public function create(User $user): bool
    {
        return $user->can('configure inventory');
    }

    public function update(User $user, Ingredient $ingredient): bool
    {
        return $user->can('configure inventory');
    }

    /** Only an unused ingredient (no ledger entries, no recipe) can be deleted. */
    public function delete(User $user, Ingredient $ingredient): bool
    {
        return $user->can('configure inventory')
            && ! $ingredient->movements()->exists()
            && ! $ingredient->menuItems()->exists();
    }

    /**
     * Purchase / physical-count adjustment: Owner, Manager.
     * Manual usage / wastage: also Kitchen.
     */
    public function recordMovement(User $user, Ingredient $ingredient, ?StockMovementType $type = null): bool
    {
        if (! $ingredient->is_active || ! $user->can('manage inventory')) {
            return false;
        }

        return match ($type) {
            StockMovementType::Usage, StockMovementType::Wastage => true,
            StockMovementType::Consumption => false,
            default => $user->can('configure inventory'), // purchase, adjustment, unknown
        };
    }
}
