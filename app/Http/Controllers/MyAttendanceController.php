<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Services\AttendanceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Every staff member: clock in / out and see own attendance.
 */
class MyAttendanceController extends Controller
{
    public function __construct(protected AttendanceService $attendance) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $month = rescue(fn () => CarbonImmutable::createFromFormat('!Y-m', (string) $request->input('month')), null, false) ?: CarbonImmutable::today();

        $records = $user->attendances()
            ->whereBetween('date', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()])
            ->orderByDesc('date')
            ->get();

        return view('attendance.me', [
            'user' => $user->load('shift'),
            'month' => $month,
            'records' => $records,
            'open' => $this->attendance->openAttendance($user),
            'today' => $user->attendances()->whereDate('date', today())->first(),
            'totals' => [
                'days' => $records->filter(fn (Attendance $a) => $a->status->isPresent())->count(),
                'late' => $records->where('late_minutes', '>', 0)->count(),
                'worked' => (int) $records->sum('worked_minutes'),
                'overtime' => (int) $records->sum('overtime_minutes'),
            ],
        ]);
    }

    public function clockIn(Request $request): RedirectResponse
    {
        $record = $this->attendance->clockIn($request->user());

        $message = 'Clocked in at '.$record->clock_in->format('h:i A').'.';
        if ($record->late_minutes) {
            $message .= " Late by {$record->late_minutes} min.";
        }

        return back()->with('status', $message);
    }

    public function clockOut(Request $request): RedirectResponse
    {
        $record = $this->attendance->clockOut($request->user());

        return back()->with('status', 'Clocked out at '.$record->clock_out->format('h:i A').'. Worked '.Attendance::hours($record->worked_minutes).'.');
    }
}
