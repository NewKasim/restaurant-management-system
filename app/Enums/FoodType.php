<?php

namespace App\Enums;

enum FoodType: string
{
    case Veg = 'veg';
    case NonVeg = 'non_veg';
    case Egg = 'egg';

    public function label(): string
    {
        return match ($this) {
            self::Veg => 'Veg',
            self::NonVeg => 'Non-Veg',
            self::Egg => 'Egg',
        };
    }

    /** Tailwind colour used for the Indian veg/non-veg dot symbol. */
    public function color(): string
    {
        return match ($this) {
            self::Veg => 'green',
            self::NonVeg => 'red',
            self::Egg => 'yellow',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
