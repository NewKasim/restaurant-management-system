<?php

namespace App\Http\Controllers;

use App\Enums\TableStatus;
use App\Http\Requests\Table\ChangeTableStatusRequest;
use App\Http\Requests\Table\RestaurantTableRequest;
use App\Models\RestaurantTable;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RestaurantTableController extends Controller
{
    /**
     * Floor view with status summary and filters.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', RestaurantTable::class);

        app(ReservationService::class)->syncTableStatuses();

        $filters = $request->only(['area', 'status']);
        $canConfigure = $request->user()->can('create', RestaurantTable::class);

        $tables = RestaurantTable::query()
            ->with('openOrder')
            ->unless($canConfigure, fn ($q) => $q->active()) // waiters see only active tables
            ->filter($filters)
            ->ordered()
            ->get();

        $counts = RestaurantTable::active()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('tables.index', [
            'tables' => $tables->groupBy(fn ($t) => $t->area ?: 'General'),
            'filters' => $filters,
            'counts' => $counts,
            'areas' => RestaurantTable::whereNotNull('area')->distinct()->orderBy('area')->pluck('area'),
            'statuses' => TableStatus::cases(),
            'upcoming' => app(ReservationService::class)->nextByTable(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', RestaurantTable::class);

        return $this->form(new RestaurantTable(['capacity' => 4, 'is_active' => true]));
    }

    public function store(RestaurantTableRequest $request): RedirectResponse
    {
        RestaurantTable::create($request->validated());

        return redirect()->route('tables.index')->with('status', 'Table added.');
    }

    public function edit(RestaurantTable $table): View
    {
        Gate::authorize('update', $table);

        return $this->form($table);
    }

    public function update(RestaurantTableRequest $request, RestaurantTable $table): RedirectResponse
    {
        $table->update($request->validated());

        return redirect()->route('tables.index')->with('status', "Table {$table->number} updated.");
    }

    public function destroy(RestaurantTable $table): RedirectResponse
    {
        Gate::authorize('update', $table); // 403 for roles that cannot configure tables

        if (! Gate::allows('delete', $table)) {
            return back()->with('error', "Table {$table->number} is {$table->status->value}. Only a free table can be deleted.");
        }

        $table->delete();

        return redirect()->route('tables.index')->with('status', "Table {$table->number} deleted.");
    }

    public function changeStatus(ChangeTableStatusRequest $request, RestaurantTable $table): RedirectResponse
    {
        if ($table->openOrder()->exists()) {
            return back()->with('error', "Table {$table->number} has a running order. Complete or cancel the order first.");
        }

        $table->update(['status' => $request->validated('status')]);

        return back()->with('status', "Table {$table->number} is now {$table->status->value}.");
    }

    protected function form(RestaurantTable $table): View
    {
        return view('tables.form', [
            'table' => $table,
            'areas' => RestaurantTable::whereNotNull('area')->distinct()->orderBy('area')->pluck('area'),
        ]);
    }
}
