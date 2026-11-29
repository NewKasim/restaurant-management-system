<?php

namespace App\Services;

use App\Enums\KotStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Kot;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KitchenService
{
    public function __construct(protected InventoryService $inventory) {}

    /**
     * Running tickets (open orders only), oldest first.
     *
     * @param  array<int, KotStatus>  $statuses  ticket statuses to include
     * @return Collection<int, Kot>
     */
    public function tickets(array $statuses = [KotStatus::Pending, KotStatus::Preparing, KotStatus::Ready]): Collection
    {
        $items = OrderItem::query()
            ->with('order.restaurantTable')
            ->whereNull('cancelled_at')
            ->whereIn('kot_status', [KotStatus::Pending, KotStatus::Preparing, KotStatus::Ready])
            ->whereHas('order', fn ($q) => $q->whereIn('status', OrderStatus::running()))
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return $items
            ->groupBy(fn (OrderItem $i) => $i->order_id.'-'.$i->batch)
            ->map(fn (Collection $group) => new Kot($group->first()->order, $group->first()->batch, $group->values()))
            ->filter(fn (Kot $kot) => in_array($kot->status(), $statuses, true))
            ->sortBy(fn (Kot $kot) => $kot->createdAt())
            ->values();
    }

    /** Build one ticket (for print / detail). */
    public function ticket(Order $order, int $batch): Kot
    {
        $items = $order->items()->whereNull('cancelled_at')->where('batch', $batch)->orderBy('id')->get();
        abort_if($items->isEmpty(), 404);

        return new Kot($order, $batch, $items);
    }

    /**
     * Move every item of a ticket that is exactly one step behind $to.
     * e.g. "Mark ready" moves preparing items to ready.
     */
    public function advanceBatch(Order $order, int $batch, KotStatus $to): int
    {
        return DB::transaction(function () use ($order, $batch, $to) {
            $this->ensureOpen($order);

            $items = $order->items()
                ->whereNull('cancelled_at')
                ->where('batch', $batch)
                ->lockForUpdate()
                ->get()
                ->filter(fn (OrderItem $i) => $i->kot_status->next() === $to);

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['status' => "No items in KOT #{$batch} can move to {$to->value}."]);
            }

            $items->each(fn (OrderItem $i) => $this->move($i, $to));

            return $items->count();
        });
    }

    /** Move a single item one step forward. */
    public function advanceItem(OrderItem $item, KotStatus $to): void
    {
        DB::transaction(function () use ($item, $to) {
            $this->ensureOpen($item->order);

            if ($item->isCancelled() || $item->kot_status->next() !== $to) {
                throw ValidationException::withMessages(['status' => "{$item->item_name} cannot move from {$item->kot_status->value} to {$to->value}."]);
            }

            $this->move($item, $to);
        });
    }

    protected function move(OrderItem $item, KotStatus $to): void
    {
        $item->kot_status = $to;
        if ($column = $to->timestampColumn()) {
            $item->{$column} = now();
        }
        $item->save();

        // Cooking started: deduct raw material as per recipe (Step 9)
        if ($to === KotStatus::Preparing) {
            $this->inventory->consumeForOrderItem($item);
        }
    }

    protected function ensureOpen(Order $order): void
    {
        if (! $order->status->isRunning()) {
            throw ValidationException::withMessages(['status' => "Order {$order->order_number} is {$order->status->value}."]);
        }
    }
}
