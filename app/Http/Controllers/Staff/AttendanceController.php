<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\MarkAttendanceRequest;
use App\Models\Attendance;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(protected AttendanceService $attendance) {}

    /**
     * Daily attendance register: every active staff member with their record for the date.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewStaff', User::class);

        $date = $this->parseDate($request->input('date'), 'Y-m-d') ?? CarbonImmutable::today();
        if ($date->isFuture()) {
            $date = CarbonImmutable::today();
        }

        $staff = User::where('is_active', true)->with(['roles', 'shift'])->orderBy('name')->get();
        $records = Attendance::whereDate('date', $date)->with('markedBy')->get()->keyBy('user_id');

        $counts = collect(AttendanceStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $records->where('status', $s)->count()]);

        return view('staff.attendance.index', [
            'date' => $date,
            'staff' => $staff,
            'records' => $records,
            'counts' => $counts,
            'notMarked' => $staff->count() - $records->whereIn('user_id', $staff->pluck('id'))->count(),
            'statuses' => AttendanceStatus::manual(),
        ]);
    }

    public function store(MarkAttendanceRequest $request): RedirectResponse
    {
        $staff = User::findOrFail($request->validated('user_id'));
        $date = CarbonImmutable::parse($request->validated('date'));

        $record = $this->attendance->mark(
            $staff,
            $date,
            AttendanceStatus::from($request->validated('status')),
            $request->validated('clock_in'),
            $request->validated('clock_out'),
            $request->validated('notes'),
            $request->user(),
        );

        return redirect()->route('staff.attendance.index', ['date' => $date->toDateString()])
            ->with('status', "{$staff->name}: {$record->status->label()} saved.");
    }

    /**
     * Monthly summary per staff: days present / late / half day / absent / leave, hours, overtime.
     */
    public function report(Request $request): View
    {
        Gate::authorize('viewStaff', User::class);

        $month = $this->parseDate($request->input('month'), 'Y-m') ?? CarbonImmutable::today();
        $from = $month->startOfMonth();
        $to = $month->endOfMonth()->min(CarbonImmutable::today());

        $staff = User::where('is_active', true)->with('roles')->orderBy('name')->get();
        $records = Attendance::whereBetween('date', [$from->toDateString(), $month->endOfMonth()->toDateString()])->get()->groupBy('user_id');
        $days = $from->greaterThan($to) ? 0 : (int) $from->diffInDays($to) + 1;

        $rows = $staff->map(function (User $user) use ($records, $days) {
            $list = $records->get($user->id, collect());
            $byStatus = fn (AttendanceStatus $s) => $list->where('status', $s)->count();

            return [
                'user' => $user,
                'present' => $byStatus(AttendanceStatus::Present),
                'late' => $byStatus(AttendanceStatus::Late),
                'half_day' => $byStatus(AttendanceStatus::HalfDay),
                'absent' => $byStatus(AttendanceStatus::Absent),
                'leave' => $byStatus(AttendanceStatus::Leave),
                'not_marked' => max(0, $days - $list->count()),
                'late_minutes' => (int) $list->sum('late_minutes'),
                'worked_minutes' => (int) $list->sum('worked_minutes'),
                'overtime_minutes' => (int) $list->sum('overtime_minutes'),
            ];
        });

        return view('staff.attendance.report', [
            'month' => $month,
            'days' => $days,
            'rows' => $rows,
        ]);
    }

    protected function parseDate(?string $value, string $format): ?CarbonImmutable
    {
        if (! $value) {
            return null;
        }
        try {
            return CarbonImmutable::createFromFormat('!'.$format, $value) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }
}
