<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\OrderItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * All stock changes go through here so that ingredients.current_stock always
 * equals the sum of its stock_movements (ledger).
 */
class InventoryService
{
    /**
     * Manual entry from the inventory screen.
     *
     * Purchase / usage / wastage: $quantity is the amount moved (positive number).
     * Adjustment: $quantity is the physical count; the difference is recorded.
     */
    public function record(Ingredient $ingredient, ?User $user, StockMovementType $type, float $quantity, ?float $unitCost = null, ?string $notes = null): StockMovement
    {
        return DB::transaction(function () use ($ingredient, $user, $type, $quantity, $unitCost, $notes) {
            $ingredient = Ingredient::lockForUpdate()->findOrFail($ingredient->id);
            $current = (float) $ingredient->current_stock;

            $delta = match ($type) {
                StockMovementType::Purchase => $quantity,
                StockMovementType::Usage, StockMovementType::Wastage => -$quantity,
                StockMovementType::Adjustment => $quantity - $current,
                StockMovementType::Consumption => throw new \LogicException('Consumption is automatic only.'),
            };

            if ($type->isOutward() && $quantity > $current) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$ingredient->format($current)} in stock.",
                ]);
            }
            if ($type === StockMovementType::Adjustment && abs($delta) < 0.0005) {
                throw ValidationException::withMessages(['quantity' => 'Physical count is same as current stock.']);
            }

            if ($type === StockMovementType::Purchase && $unitCost !== null) {
                $ingredient->cost_per_unit = $unitCost;
            }

            return $this->apply($ingredient, $type, $delta, $user?->id, $unitCost, $notes);
        });
    }

    /**
     * Deduct recipe ingredients when kitchen starts cooking an order item.
     * Safe to call twice: an item is consumed only once. Stock may go negative
     * (kitchen is never blocked) — it then shows as "Out" in alerts.
     */
    public function consumeForOrderItem(OrderItem $item): void
    {
        if (StockMovement::where('order_item_id', $item->id)->exists()) {
            return;
        }

        $menuItem = MenuItem::withTrashed()->with('ingredients')->find($item->menu_item_id);
        if (! $menuItem || $menuItem->ingredients->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($menuItem, $item) {
            foreach ($menuItem->ingredients as $recipeLine) {
                $ingredient = Ingredient::lockForUpdate()->find($recipeLine->id);
                $used = round((float) $recipeLine->pivot->quantity * $item->quantity, 3);

                $this->apply(
                    $ingredient,
                    StockMovementType::Consumption,
                    -$used,
                    null,
                    null,
                    "{$item->quantity} × {$item->item_name} (order #{$item->order_id})",
                    $item->id,
                );
            }
        });
    }

    /**
     * Replace a menu item's recipe.
     *
     * @param  array<int, array{ingredient_id:int, quantity:float|string}>  $lines
     */
    public function syncRecipe(MenuItem $menuItem, array $lines): void
    {
        $menuItem->ingredients()->sync(
            collect($lines)->mapWithKeys(fn ($l) => [(int) $l['ingredient_id'] => ['quantity' => round((float) $l['quantity'], 3)]])->all()
        );
    }

    protected function apply(Ingredient $ingredient, StockMovementType $type, float $delta, ?int $userId, ?float $unitCost, ?string $notes, ?int $orderItemId = null): StockMovement
    {
        $ingredient->current_stock = round((float) $ingredient->current_stock + $delta, 3);
        $ingredient->save();

        return $ingredient->movements()->create([
            'type' => $type,
            'quantity' => round($delta, 3),
            'balance_after' => $ingredient->current_stock,
            'unit_cost' => $unitCost,
            'notes' => $notes,
            'order_item_id' => $orderItemId,
            'user_id' => $userId,
        ]);
    }
}
