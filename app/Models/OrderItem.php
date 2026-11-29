<?php

namespace App\Models;

use App\Enums\FoodType;
use App\Enums\KotStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id', 'menu_item_id', 'item_name', 'food_type', 'unit_price', 'quantity',
    'line_total', 'notes', 'kot_status', 'batch', 'cancelled_at',
    'preparing_at', 'ready_at', 'served_at',
])]
class OrderItem extends Model
{
    protected $attributes = [
        'kot_status' => 'pending',
        'batch' => 1,
    ];

    protected function casts(): array
    {
        return [
            'food_type' => FoodType::class,
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'quantity' => 'integer',
            'batch' => 'integer',
            'cancelled_at' => 'datetime',
            'kot_status' => KotStatus::class,
            'preparing_at' => 'datetime',
            'ready_at' => 'datetime',
            'served_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class)->withTrashed();
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /** Only items the kitchen has not started can be cancelled. */
    public function isCancellable(): bool
    {
        return ! $this->isCancelled() && $this->kot_status === KotStatus::Pending;
    }
}
