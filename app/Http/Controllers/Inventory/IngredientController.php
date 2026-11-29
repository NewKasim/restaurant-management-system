<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\StockMovementType;
use App\Enums\StockUnit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\IngredientRequest;
use App\Models\Ingredient;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class IngredientController extends Controller
{
    public function __construct(protected InventoryService $inventory) {}

    /**
     * Stock list with search, low-stock filter and summary cards.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Ingredient::class);

        $filters = $request->only(['search', 'stock']);

        $ingredients = Ingredient::query()
            ->withCount('menuItems')
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('supplier', 'like', "%{$s}%")))
            ->when(($filters['stock'] ?? null) === 'low', fn ($q) => $q->lowStock())
            ->when(($filters['stock'] ?? null) === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $active = Ingredient::active()->get();

        return view('inventory.ingredients.index', [
            'ingredients' => $ingredients,
            'filters' => $filters,
            'summary' => [
                'total' => $active->count(),
                'low' => $active->filter(fn ($i) => $i->isLow() && ! $i->isOut())->count(),
                'out' => $active->filter->isOut()->count(),
                'value' => $active->sum(fn ($i) => $i->stockValue()),
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Ingredient::class);

        return $this->form(new Ingredient(['unit' => StockUnit::Kg, 'min_stock' => 0, 'cost_per_unit' => 0, 'is_active' => true]));
    }

    public function store(IngredientRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $opening = (float) ($data['opening_stock'] ?? 0);
        unset($data['opening_stock']);

        $ingredient = Ingredient::create($data + ['current_stock' => 0]);

        if ($opening > 0) {
            $this->inventory->record($ingredient, $request->user(), StockMovementType::Purchase, $opening, (float) $data['cost_per_unit'], 'Opening stock');
        }

        return redirect()->route('inventory.ingredients.show', $ingredient)->with('status', "{$ingredient->name} added.");
    }

    /**
     * Ingredient detail: stock entry form, recipes using it and movement history.
     */
    public function show(Ingredient $ingredient): View
    {
        Gate::authorize('view', $ingredient);

        return view('inventory.ingredients.show', [
            'ingredient' => $ingredient,
            'movements' => $ingredient->movements()->with('user')->latest('id')->paginate(20),
            'menuItems' => $ingredient->menuItems()->orderBy('name')->get(),
            'types' => collect(StockMovementType::manual())
                ->filter(fn ($t) => request()->user()->can('recordMovement', [$ingredient, $t]))
                ->values(),
        ]);
    }

    public function edit(Ingredient $ingredient): View
    {
        Gate::authorize('update', $ingredient);

        return $this->form($ingredient);
    }

    /** Stock quantity is not editable here; use a stock entry (ledger). */
    public function update(IngredientRequest $request, Ingredient $ingredient): RedirectResponse
    {
        $ingredient->update($request->validated());

        return redirect()->route('inventory.ingredients.show', $ingredient)->with('status', "{$ingredient->name} updated.");
    }

    public function destroy(Ingredient $ingredient): RedirectResponse
    {
        Gate::authorize('update', $ingredient);

        if (! Gate::allows('delete', $ingredient)) {
            return back()->with('error', "{$ingredient->name} has stock history or is used in a recipe. Mark it inactive instead.");
        }

        $ingredient->delete();

        return redirect()->route('inventory.ingredients.index')->with('status', 'Raw material deleted.');
    }

    protected function form(Ingredient $ingredient): View
    {
        return view('inventory.ingredients.form', [
            'ingredient' => $ingredient,
            'units' => StockUnit::cases(),
        ]);
    }
}
