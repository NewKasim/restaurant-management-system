<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Late = 'late';
    case HalfDay = 'half_day';
    case Absent = 'absent';
    case Leave = 'leave';

    public function label(): string
    {
        return match ($this) {
            self::HalfDay => 'Half day',
            default => ucfirst($this->value),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Present => 'bg-green-100 text-green-800',
            self::Late => 'bg-amber-100 text-amber-800',
            self::HalfDay => 'bg-orange-100 text-orange-800',
            self::Absent => 'bg-red-100 text-red-800',
            self::Leave => 'bg-blue-100 text-blue-800',
        };
    }

    /** Counts as a working day (staff came in). */
    public function isPresent(): bool
    {
        return in_array($this, [self::Present, self::Late, self::HalfDay], true);
    }

    /**
     * Options a manager picks by hand. "Present" is refined to Late / Half day
     * automatically from the in/out times.
     *
     * @return array<int, self>
     */
    public static function manual(): array
    {
        return [self::Present, self::Absent, self::Leave];
    }
}
