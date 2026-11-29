<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\RecipeRequest;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Recipe = raw materials used for ONE portion of a menu item.
 * Deducted automatically when the kitchen starts preparing the item.
 */
class RecipeController extends Controller
{
    public function __construct(protected InventoryService $inventory) {}

    public function edit(MenuItem $item): View
    {
        Gate::authorize('update', $item);

        $item->load('ingredients');

        return view('menu.items.recipe', [
            'item' => $item,
            'lines' => old('lines', $item->ingredients->map(fn ($i) => [
                'ingredient_id' => $i->id,
                'quantity' => rtrim(rtrim($i->pivot->quantity, '0'), '.'),
            ])->all()),
            'ingredients' => Ingredient::active()->orWhereIn('id', $item->ingredients->pluck('id'))->orderBy('name')->get(),
        ]);
    }

    public function update(RecipeRequest $request, MenuItem $item): RedirectResponse
    {
        $this->inventory->syncRecipe($item, $request->validated('lines', []));

        return redirect()->route('menu.items.recipe.edit', $item)->with('status', "Recipe for {$item->name} saved.");
    }
}
