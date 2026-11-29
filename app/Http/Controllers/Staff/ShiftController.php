<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\ShiftRequest;
use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Shift::class);

        return view('staff.shifts.index', [
            'shifts' => Shift::withCount(['users' => fn ($q) => $q->where('is_active', true)])->orderBy('start_time')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Shift::class);

        return view('staff.shifts.form', ['shift' => new Shift(['grace_minutes' => 10, 'half_day_minutes' => 240, 'is_active' => true])]);
    }

    public function store(ShiftRequest $request): RedirectResponse
    {
        $shift = Shift::create($request->validated());

        return redirect()->route('staff.shifts.index')->with('status', "{$shift->name} shift added.");
    }

    public function edit(Shift $shift): View
    {
        Gate::authorize('update', $shift);

        return view('staff.shifts.form', ['shift' => $shift]);
    }

    /** Changes apply to new attendance only; old days keep their shift snapshot. */
    public function update(ShiftRequest $request, Shift $shift): RedirectResponse
    {
        $shift->update($request->validated());

        return redirect()->route('staff.shifts.index')->with('status', "{$shift->name} shift updated.");
    }

    public function destroy(Shift $shift): RedirectResponse
    {
        Gate::authorize('update', $shift);

        if (! Gate::allows('delete', $shift)) {
            return back()->with('error', "{$shift->name} has staff assigned. Move them to another shift first.");
        }

        $shift->delete();

        return redirect()->route('staff.shifts.index')->with('status', 'Shift deleted.');
    }
}
