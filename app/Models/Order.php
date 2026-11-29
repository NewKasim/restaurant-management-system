<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_number', 'type', 'status', 'restaurant_table_id', 'created_by', 'guests',
    'customer_name', 'customer_phone', 'customer_id', 'delivery_address', 'notes', 'subtotal',
    'completed_at', 'cancelled_at', 'cancel_reason',
])]
class Order extends Model
{
    use HasFactory;

    protected $attributes = [
        'status' => 'open',
        'subtotal' => 0,
    ];

    protected function casts(): array
    {
        return [
            'type' => OrderType::class,
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:2',
            'guests' => 'integer',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function restaurantTable(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'restaurant_table_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Items that are not cancelled. */
    public function activeItems(): HasMany
    {
        return $this->items()->whereNull('cancelled_at');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** Non-void invoices (current bill, can be several when split). */
    public function activeInvoices(): HasMany
    {
        return $this->invoices()->where('status', '!=', 'void')->orderBy('split_no');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', OrderStatus::Open);
    }

    /** Open or billed: still on the floor. */
    public function scopeRunning(Builder $query): Builder
    {
        return $query->whereIn('status', OrderStatus::running());
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, fn ($q, $s) => $s === 'running' ? $q->running() : $q->where('status', $s))
            ->when($filters['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->when($filters['date'] ?? null, fn ($q, $d) => $q->whereDate('created_at', $d))
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('order_number', 'like', "%{$s}%")
                ->orWhere('customer_name', 'like', "%{$s}%")
                ->orWhere('customer_phone', 'like', "%{$s}%")));
    }

    public function isOpen(): bool
    {
        return $this->status === OrderStatus::Open;
    }

    public function isBilled(): bool
    {
        return $this->status === OrderStatus::Billed;
    }

    public function isRunning(): bool
    {
        return $this->status->isRunning();
    }

    public function recalculate(): void
    {
        $this->subtotal = $this->activeItems()->sum('line_total');
        $this->save();
    }

    public function nextBatch(): int
    {
        return (int) $this->items()->max('batch') + 1;
    }

    /** "T3 · 4 guests" / "Takeaway · Rahul" — short label for lists. */
    public function headline(): string
    {
        return match ($this->type) {
            OrderType::DineIn => 'Table '.($this->restaurantTable?->number ?? '-'),
            default => $this->customer_name ?: $this->type->label(),
        };
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
