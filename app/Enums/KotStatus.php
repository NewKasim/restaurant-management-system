<?php

namespace App\Enums;

/**
 * Kitchen Order Ticket flow: pending -> preparing -> ready -> served.
 */
enum KotStatus: string
{
    case Pending = 'pending';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Served = 'served';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** The only status this one may move to (null = final). */
    public function next(): ?self
    {
        return match ($this) {
            self::Pending => self::Preparing,
            self::Preparing => self::Ready,
            self::Ready => self::Served,
            self::Served => null,
        };
    }

    /** Button text for moving to the next status. */
    public function actionLabel(): ?string
    {
        return match ($this) {
            self::Pending => 'Start preparing',
            self::Preparing => 'Mark ready',
            self::Ready => 'Mark served',
            self::Served => null,
        };
    }

    /** Timestamp column set when an item reaches this status. */
    public function timestampColumn(): ?string
    {
        return match ($this) {
            self::Preparing => 'preparing_at',
            self::Ready => 'ready_at',
            self::Served => 'served_at',
            self::Pending => null,
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-gray-100 text-gray-700',
            self::Preparing => 'bg-orange-100 text-orange-800',
            self::Ready => 'bg-green-100 text-green-800',
            self::Served => 'bg-blue-100 text-blue-800',
        };
    }

    public function headerClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-gray-700',
            self::Preparing => 'bg-orange-500',
            self::Ready => 'bg-green-600',
            self::Served => 'bg-blue-600',
        };
    }
}
