<?php

namespace App\Http\Controllers\Staff;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StaffRequest;
use App\Models\Shift;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StaffController extends Controller
{
    /**
     * Staff list with role, shift and today's attendance.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewStaff', User::class);

        $filters = $request->only(['search', 'role', 'status']);

        $staff = User::query()
            ->with(['roles', 'shift', 'todayAttendance'])
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->when(Role::tryFrom((string) ($filters['role'] ?? '')), fn ($q, $role) => $q->role($role->value))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($q) => $q->where('is_active', false), fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('staff.index', [
            'staff' => $staff,
            'filters' => $filters,
            'roles' => Role::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('createStaff', User::class);

        return $this->form($request, new User(['is_active' => true, 'joining_date' => today()]));
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        $staff = DB::transaction(function () use ($request) {
            $data = $request->safe()->except(['role', 'password_confirmation']);
            $staff = User::create($data + ['email_verified_at' => now()]);
            $staff->syncRoles([$request->validated('role')]);

            return $staff;
        });

        return redirect()->route('staff.index')->with('status', "{$staff->name} added. They can log in with {$staff->email}.");
    }

    public function edit(Request $request, User $staff): View
    {
        Gate::authorize('updateStaff', $staff);

        return $this->form($request, $staff);
    }

    public function update(StaffRequest $request, User $staff): RedirectResponse
    {
        DB::transaction(function () use ($request, $staff) {
            $data = $request->safe()->except(['role', 'password_confirmation']);
            if (blank($data['password'] ?? null)) {
                unset($data['password']);
            }
            $staff->update($data);
            $staff->syncRoles([$request->validated('role')]);
        });

        return redirect()->route('staff.index')->with('status', "{$staff->name} updated.");
    }

    protected function form(Request $request, User $staff): View
    {
        return view('staff.form', [
            'staff' => $staff,
            'roles' => app(UserPolicy::class)->assignableRoles($request->user()),
            'shifts' => Shift::active()->orWhere('id', $staff->shift_id)->orderBy('start_time')->get(),
        ]);
    }
}
