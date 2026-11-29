<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';     // set by payments (Step 8)
    case Void = 'void';     // cancelled bill, number kept for GST audit trail

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Unpaid => 'bg-yellow-100 text-yellow-800',
            self::Paid => 'bg-green-100 text-green-800',
            self::Void => 'bg-gray-200 text-gray-600 line-through',
        };
    }
}
