<?php

namespace App\Support;

use App\Enums\KotStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A Kitchen Order Ticket = one "batch" of items of one order.
 * Read model only (not stored); built by KitchenService.
 */
class Kot
{
    /**
     * @param  Collection<int, OrderItem>  $items  non-cancelled items of this batch
     */
    public function __construct(
        public readonly Order $order,
        public readonly int $batch,
        public readonly Collection $items,
    ) {}

    /** Ticket status = least advanced item status. */
    public function status(): KotStatus
    {
        $order = array_flip(array_map(fn ($c) => $c->value, KotStatus::cases()));

        return $this->items
            ->map(fn ($i) => $i->kot_status)
            ->sortBy(fn (KotStatus $s) => $order[$s->value])
            ->first() ?? KotStatus::Served;
    }

    public function createdAt(): Carbon
    {
        return $this->items->min('created_at');
    }

    /** Minutes since the ticket was sent to kitchen. */
    public function ageMinutes(): int
    {
        return (int) $this->createdAt()->diffInMinutes(now());
    }

    public function key(): string
    {
        return $this->order->id.'-'.$this->batch;
    }
}
