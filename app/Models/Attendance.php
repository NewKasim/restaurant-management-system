<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'date', 'shift_id', 'shift_start', 'shift_end', 'clock_in', 'clock_out', 'status', 'late_minutes', 'worked_minutes', 'overtime_minutes', 'notes', 'marked_by'])]
class Attendance extends Model
{
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'shift_start' => 'datetime',
            'shift_end' => 'datetime',
            'clock_in' => 'datetime',
            'clock_out' => 'datetime',
            'status' => AttendanceStatus::class,
            'late_minutes' => 'integer',
            'worked_minutes' => 'integer',
            'overtime_minutes' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function markedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    public function isOpen(): bool
    {
        return $this->clock_in !== null && $this->clock_out === null;
    }

    /** 485 -> "8h 05m" */
    public static function hours(int $minutes): string
    {
        return $minutes ? sprintf('%dh %02dm', intdiv($minutes, 60), $minutes % 60) : '—';
    }
}
