<?php

namespace App\Enums;

enum TableStatus: string
{
    case Free = 'free';
    case Occupied = 'occupied';
    case Reserved = 'reserved';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Tailwind classes for the floor view card. */
    public function classes(): string
    {
        return match ($this) {
            self::Free => 'bg-green-50 border-green-400 text-green-800',
            self::Occupied => 'bg-red-50 border-red-400 text-red-800',
            self::Reserved => 'bg-yellow-50 border-yellow-400 text-yellow-800',
        };
    }

    public function dot(): string
    {
        return match ($this) {
            self::Free => 'bg-green-500',
            self::Occupied => 'bg-red-500',
            self::Reserved => 'bg-yellow-500',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
