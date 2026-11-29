<?php

namespace App\Enums;

enum LoyaltyType: string
{
    case Earn = 'earn';       // bill fully paid
    case Redeem = 'redeem';   // used as discount on a bill
    case Reverse = 'reverse'; // undo of earn / redeem (payment or bill voided)
    case Adjust = 'adjust';   // manual correction by owner / manager

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Earn => 'bg-green-100 text-green-800',
            self::Redeem => 'bg-indigo-100 text-indigo-800',
            self::Reverse => 'bg-gray-100 text-gray-700',
            self::Adjust => 'bg-amber-100 text-amber-800',
        };
    }
}
