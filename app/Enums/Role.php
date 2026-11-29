<?php

namespace App\Enums;

/**
 * Application roles. Values are the role names stored by Spatie Permission.
 */
enum Role: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Waiter = 'waiter';
    case Kitchen = 'kitchen';
    case Cashier = 'cashier';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner / Admin',
            self::Manager => 'Manager',
            self::Waiter => 'Waiter',
            self::Kitchen => 'Kitchen (Chef)',
            self::Cashier => 'Cashier',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
