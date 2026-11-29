<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Open = 'open';           // running order, items can be added
    case Billed = 'billed';       // bill generated, waiting for payment (no more items)
    case Completed = 'completed'; // closed (billing/payment hooks in Step 7-8)
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Open => 'bg-green-100 text-green-800',
            self::Billed => 'bg-yellow-100 text-yellow-800',
            self::Completed => 'bg-gray-100 text-gray-700',
            self::Cancelled => 'bg-red-100 text-red-700',
        };
    }

    /** Statuses where the order is still on the floor (table occupied, kitchen active). */
    public static function running(): array
    {
        return [self::Open, self::Billed];
    }

    public function isRunning(): bool
    {
        return in_array($this, self::running(), true);
    }
}
