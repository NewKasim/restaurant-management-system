<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Clock in / out and manual attendance. Late, half day, worked and overtime
 * minutes are always calculated here from the shift + in/out times.
 */
class AttendanceService
{
    /** Open attendance older than this cannot be clocked out by the staff (manager fixes it). */
    public const MAX_SHIFT_HOURS = 20;

    public function clockIn(User $user, ?CarbonInterface $at = null): Attendance
    {
        $at = CarbonImmutable::parse($at ?? now());

        return DB::transaction(function () use ($user, $at) {
            if ($this->openAttendance($user, $at)) {
                throw ValidationException::withMessages(['attendance' => 'You are already clocked in. Clock out first.']);
            }

            $existing = Attendance::where('user_id', $user->id)->whereDate('date', $at->toDateString())->lockForUpdate()->first();
            if ($existing) {
                throw ValidationException::withMessages(['attendance' => match (true) {
                    $existing->status === AttendanceStatus::Leave => 'You are marked on leave today. Ask your manager.',
                    $existing->status === AttendanceStatus::Absent => 'You are marked absent today. Ask your manager.',
                    default => 'Attendance for today is already done.',
                }]);
            }

            $attendance = new Attendance(['user_id' => $user->id, 'date' => $at->toDateString()]);
            $this->applyShift($attendance, $user);
            $attendance->clock_in = $at;

            return $this->evaluate($attendance);
        });
    }

    public function clockOut(User $user, ?CarbonInterface $at = null): Attendance
    {
        $at = CarbonImmutable::parse($at ?? now());

        return DB::transaction(function () use ($user, $at) {
            $attendance = $this->openAttendance($user, $at);
            if (! $attendance) {
                throw ValidationException::withMessages(['attendance' => 'You are not clocked in.']);
            }

            $attendance->clock_out = $at;

            return $this->evaluate($attendance);
        });
    }

    /**
     * Latest clock-in without clock-out in the last MAX_SHIFT_HOURS
     * (covers night shifts that end after midnight).
     */
    public function openAttendance(User $user, ?CarbonInterface $at = null): ?Attendance
    {
        $at = CarbonImmutable::parse($at ?? now());

        return Attendance::where('user_id', $user->id)
            ->whereNotNull('clock_in')
            ->whereNull('clock_out')
            ->where('clock_in', '>=', $at->subHours(self::MAX_SHIFT_HOURS))
            ->latest('clock_in')
            ->first();
    }

    /**
     * Manager marks / corrects a day. Times are "HH:MM" on that date; an out
     * time earlier than the in time means next day (night shift).
     */
    public function mark(User $staff, CarbonInterface $date, AttendanceStatus $status, ?string $in, ?string $out, ?string $notes, User $by): Attendance
    {
        $day = CarbonImmutable::parse($date->toDateString());

        $attendance = Attendance::where('user_id', $staff->id)->whereDate('date', $day->toDateString())->first()
            ?? new Attendance(['user_id' => $staff->id, 'date' => $day->toDateString()]);
        if (! $attendance->exists || ! $attendance->shift_start) {
            $this->applyShift($attendance, $staff);
        }

        $attendance->fill(['notes' => $notes, 'marked_by' => $by->id, 'status' => $status]);

        if ($status->isPresent()) {
            $clockIn = $day->setTimeFromTimeString($in);
            $clockOut = $out ? $day->setTimeFromTimeString($out) : null;
            if ($clockOut && $clockOut->lessThanOrEqualTo($clockIn)) {
                $clockOut = $clockOut->addDay();
            }
            $attendance->clock_in = $clockIn;
            $attendance->clock_out = $clockOut;
        } else {
            $attendance->clock_in = null;
            $attendance->clock_out = null;
        }

        return $this->evaluate($attendance);
    }

    protected function applyShift(Attendance $attendance, User $user): void
    {
        $shift = $user->shift;
        if ($shift) {
            [$start, $end] = $shift->windowFor(CarbonImmutable::parse($attendance->date));
            $attendance->shift_id = $shift->id;
            $attendance->shift_start = $start;
            $attendance->shift_end = $end;
        }
    }

    /**
     * Recalculate late / worked / overtime minutes and the final status, then save.
     */
    public function evaluate(Attendance $attendance): Attendance
    {
        $attendance->late_minutes = 0;
        $attendance->worked_minutes = 0;
        $attendance->overtime_minutes = 0;

        $manualOff = in_array($attendance->status, [AttendanceStatus::Absent, AttendanceStatus::Leave], true);

        if (! $manualOff && $attendance->clock_in) {
            $in = CarbonImmutable::parse($attendance->clock_in);
            $shift = $attendance->shift;
            $grace = $shift?->grace_minutes ?? 0;

            if ($attendance->shift_start) {
                $start = CarbonImmutable::parse($attendance->shift_start);
                if ($in->greaterThan($start->addMinutes($grace))) {
                    $attendance->late_minutes = (int) $start->diffInMinutes($in);
                }
            }

            $status = $attendance->late_minutes > 0 ? AttendanceStatus::Late : AttendanceStatus::Present;

            if ($attendance->clock_out) {
                $out = CarbonImmutable::parse($attendance->clock_out);
                $attendance->worked_minutes = (int) $in->diffInMinutes($out);

                if ($attendance->shift_start && $attendance->shift_end) {
                    $planned = (int) CarbonImmutable::parse($attendance->shift_start)->diffInMinutes(CarbonImmutable::parse($attendance->shift_end));
                    $attendance->overtime_minutes = max(0, $attendance->worked_minutes - $planned);
                }
                if ($shift && $attendance->worked_minutes < $shift->half_day_minutes) {
                    $status = AttendanceStatus::HalfDay;
                }
            }

            $attendance->status = $status;
        }

        $attendance->save();

        return $attendance;
    }
}
