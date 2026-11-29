<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Booked = 'booked';
    case Seated = 'seated';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::NoShow => 'No show',
            default => ucfirst($this->value),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Booked => 'bg-yellow-100 text-yellow-800',
            self::Seated => 'bg-green-100 text-green-800',
            self::Cancelled => 'bg-gray-100 text-gray-600',
            self::NoShow => 'bg-red-100 text-red-800',
        };
    }
}
