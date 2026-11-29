<?php

namespace App\Enums;

enum StockUnit: string
{
    case Kg = 'kg';
    case Gram = 'g';
    case Litre = 'l';
    case Ml = 'ml';
    case Piece = 'pcs';
    case Dozen = 'dozen';
    case Packet = 'packet';

    public function label(): string
    {
        return match ($this) {
            self::Kg => 'Kilogram (kg)',
            self::Gram => 'Gram (g)',
            self::Litre => 'Litre (l)',
            self::Ml => 'Millilitre (ml)',
            self::Piece => 'Piece (pcs)',
            self::Dozen => 'Dozen',
            self::Packet => 'Packet',
        };
    }
}
