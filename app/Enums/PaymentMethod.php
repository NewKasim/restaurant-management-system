<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Upi = 'upi';
    case Card = 'card';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Upi => 'UPI',
            self::Card => 'Card',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Cash => '💵',
            self::Upi => '📱',
            self::Card => '💳',
        };
    }
}
