<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\TableStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * All order write operations live here so that table status, totals and
 * order numbers always stay consistent (every method runs in a transaction).
 */
class OrderService
{
    /**
     * Create a new order with its first batch of items.
     *
     * @param  array<string, mixed>  $data  validated order fields
     * @param  array<int, array{menu_item_id:int, quantity:int, notes?:string|null}>  $items
     */
    public function create(User $user, array $data, array $items): Order
    {
        return DB::transaction(function () use ($user, $data, $items) {
            $type = OrderType::from($data['type']);
            $table = null;

            if ($type === OrderType::DineIn) {
                $table = RestaurantTable::lockForUpdate()->findOrFail($data['restaurant_table_id']);

                if ($table->status === TableStatus::Occupied || $table->openOrder()->exists()) {
                    throw ValidationException::withMessages([
                        'restaurant_table_id' => "Table {$table->number} already has a running order.",
                    ]);
                }
            }

            $order = Order::create([
                'order_number' => $this->nextOrderNumber(),
                'type' => $type,
                'status' => OrderStatus::Open,
                'restaurant_table_id' => $table?->id,
                'created_by' => $user->id,
                'guests' => $type === OrderType::DineIn ? ($data['guests'] ?? null) : null,
                'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'customer_id' => app(CustomerService::class)->findOrCreate($data['customer_phone'] ?? null, $data['customer_name'] ?? null)?->id,
                'delivery_address' => $type === OrderType::Delivery ? ($data['delivery_address'] ?? null) : null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->insertItems($order, $items, 1);
            $table?->update(['status' => TableStatus::Occupied]);

            if (! empty($data['reservation_id'])) {
                $reservation = Reservation::lockForUpdate()->findOrFail($data['reservation_id']);
                if ($type !== OrderType::DineIn) {
                    throw ValidationException::withMessages(['reservation_id' => 'A reservation can be seated only with a dine-in order.']);
                }
                if (! $order->customer_id && $reservation->customer_id) {
                    $order->update(['customer_id' => $reservation->customer_id, 'customer_name' => $reservation->customer_name, 'customer_phone' => $reservation->customer_phone]);
                }
                app(ReservationService::class)->markSeated($reservation, $order);
            }

            return $order;
        });
    }

    /**
     * Add more items to a running order (creates a new KOT batch).
     *
     * @param  array<int, array{menu_item_id:int, quantity:int, notes?:string|null}>  $items
     */
    public function addItems(Order $order, array $items): Order
    {
        return DB::transaction(function () use ($order, $items) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $this->ensureOpen($order);
            $this->insertItems($order, $items, $order->nextBatch());

            return $order;
        });
    }

    public function cancelItem(OrderItem $item): void
    {
        DB::transaction(function () use ($item) {
            $this->ensureOpen($item->order);

            if (! $item->isCancellable()) {
                throw ValidationException::withMessages(['item' => 'Item is already in kitchen or cancelled.']);
            }

            $item->update(['cancelled_at' => now()]);
            $item->order->recalculate();
        });
    }

    public function cancel(Order $order, string $reason): void
    {
        DB::transaction(function () use ($order, $reason) {
            $this->ensureOpen($order);

            $order->items()->whereNull('cancelled_at')->update(['cancelled_at' => now()]);
            $order->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);
            $order->recalculate();
            $this->releaseTable($order);
        });
    }

    /**
     * Close a billed order and free its table. Payments (Step 8) call this once the bill is paid.
     */
    public function complete(Order $order): void
    {
        DB::transaction(function () use ($order) {
            if (! $order->isBilled()) {
                throw ValidationException::withMessages(['order' => 'Generate the bill before completing the order.']);
            }

            $order->update(['status' => OrderStatus::Completed, 'completed_at' => now()]);
            $this->releaseTable($order);
        });
    }

    /**
     * @param  array<int, array{menu_item_id:int, quantity:int, notes?:string|null}>  $items
     */
    protected function insertItems(Order $order, array $items, int $batch): void
    {
        $menu = MenuItem::whereIn('id', array_column($items, 'menu_item_id'))->get()->keyBy('id');

        foreach ($items as $row) {
            $menuItem = $menu->get($row['menu_item_id']);

            if (! $menuItem || ! $menuItem->is_available) {
                throw ValidationException::withMessages(['items' => ($menuItem->name ?? 'An item').' is not available right now.']);
            }

            // Price always comes from the database, never from the browser.
            $order->items()->create([
                'menu_item_id' => $menuItem->id,
                'item_name' => $menuItem->name,
                'food_type' => $menuItem->food_type,
                'unit_price' => $menuItem->price,
                'quantity' => $row['quantity'],
                'line_total' => round((float) $menuItem->price * $row['quantity'], 2),
                'notes' => $row['notes'] ?? null,
                'batch' => $batch,
            ]);
        }

        $order->recalculate();
    }

    protected function ensureOpen(Order $order): void
    {
        if (! $order->isOpen()) {
            throw ValidationException::withMessages(['order' => "Order {$order->order_number} is {$order->status->value}."]);
        }
    }

    protected function releaseTable(Order $order): void
    {
        if ($order->restaurant_table_id) {
            RestaurantTable::whereKey($order->restaurant_table_id)->update([
                'status' => TableStatus::Free,
                'status_changed_at' => now(),
            ]);
        }
    }

    /** ORD-YYMMDD-#### — sequence restarts every day. */
    protected function nextOrderNumber(): string
    {
        $prefix = 'ORD-'.now()->format('ymd').'-';

        $last = Order::where('order_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('order_number')
            ->value('order_number');

        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
