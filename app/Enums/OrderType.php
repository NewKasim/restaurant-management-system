<?php

namespace App\Enums;

enum OrderType: string
{
    case DineIn = 'dine_in';
    case Takeaway = 'takeaway';
    case Delivery = 'delivery';

    public function label(): string
    {
        return match ($this) {
            self::DineIn => 'Dine-in',
            self::Takeaway => 'Takeaway',
            self::Delivery => 'Delivery',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::DineIn => '🍽',
            self::Takeaway => '🥡',
            self::Delivery => '🛵',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::DineIn => 'bg-indigo-100 text-indigo-800',
            self::Takeaway => 'bg-amber-100 text-amber-800',
            self::Delivery => 'bg-sky-100 text-sky-800',
        };
    }
}
