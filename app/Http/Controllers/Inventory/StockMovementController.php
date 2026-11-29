<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StockMovementRequest;
use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Services\InventoryService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    public function __construct(protected InventoryService $inventory) {}

    /**
     * Stock ledger for all raw materials, filter by date / type / ingredient.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Ingredient::class);

        $from = $this->date($request->input('from')) ?? now()->subDays(6)->startOfDay();
        $to = $this->date($request->input('to')) ?? now();
        $filters = $request->only(['type', 'ingredient']) + ['from' => $from->toDateString(), 'to' => $to->toDateString()];

        $query = StockMovement::query()
            ->with(['ingredient', 'user'])
            ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->when(StockMovementType::tryFrom((string) ($filters['type'] ?? '')), fn ($q, $t) => $q->where('type', $t))
            ->when($filters['ingredient'] ?? null, fn ($q, $id) => $q->where('ingredient_id', $id));

        return view('inventory.movements.index', [
            'movements' => (clone $query)->latest('id')->paginate(30)->withQueryString(),
            'filters' => $filters,
            'types' => StockMovementType::cases(),
            'ingredients' => Ingredient::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StockMovementRequest $request, Ingredient $ingredient): RedirectResponse
    {
        $type = $request->type();

        $this->inventory->record(
            $ingredient,
            $request->user(),
            $type,
            (float) $request->validated('quantity'),
            $request->filled('unit_cost') ? (float) $request->validated('unit_cost') : null,
            $request->validated('notes'),
        );

        $ingredient->refresh();

        return redirect()->route('inventory.ingredients.show', $ingredient)
            ->with('status', "{$type->label()} saved. Stock now {$ingredient->format($ingredient->current_stock)}.");
    }

    protected function date(?string $value): ?CarbonImmutable
    {
        try {
            return $value ? CarbonImmutable::parse($value) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
