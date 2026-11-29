<?php

namespace App\Enums;

enum ReservationOccasion: string
{
    case Birthday = 'birthday';
    case Anniversary = 'anniversary';
    case Business = 'business';
    case Family = 'family';
    case Other = 'other';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Birthday => '🎂',
            self::Anniversary => '💍',
            self::Business => '💼',
            self::Family => '👨‍👩‍👧',
            self::Other => '⭐',
        };
    }
}
