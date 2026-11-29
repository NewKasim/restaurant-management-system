<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Purchase = 'purchase';     // stock in from supplier
    case Usage = 'usage';           // manual kitchen usage
    case Consumption = 'consumption'; // automatic, from recipe when an order item is cooked
    case Wastage = 'wastage';       // spoiled / spilled
    case Adjustment = 'adjustment'; // physical count correction (+/-)

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Whether the entered quantity reduces stock. */
    public function isOutward(): bool
    {
        return in_array($this, [self::Usage, self::Consumption, self::Wastage], true);
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Purchase => 'bg-green-100 text-green-800',
            self::Usage, self::Consumption => 'bg-blue-100 text-blue-800',
            self::Wastage => 'bg-red-100 text-red-800',
            self::Adjustment => 'bg-gray-100 text-gray-700',
        };
    }

    /** Types a user can enter by hand. */
    public static function manual(): array
    {
        return [self::Purchase, self::Usage, self::Wastage, self::Adjustment];
    }
}
