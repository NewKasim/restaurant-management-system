<?php

namespace App\Models;

use App\Enums\ReservationOccasion;
use App\Enums\ReservationStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'reservation_number', 'customer_id', 'customer_name', 'customer_phone', 'guests', 'reserved_at',
    'duration_minutes', 'restaurant_table_id', 'status', 'occasion', 'notes', 'order_id', 'seated_at',
    'cancelled_at', 'cancel_reason', 'created_by',
])]
class Reservation extends Model
{
    protected function casts(): array
    {
        return [
            'reserved_at' => 'datetime',
            'seated_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'status' => ReservationStatus::class,
            'occasion' => ReservationOccasion::class,
            'guests' => 'integer',
            'duration_minutes' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function restaurantTable(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeBooked(Builder $query): Builder
    {
        return $query->where('status', ReservationStatus::Booked);
    }

    public function scopeOnDate(Builder $query, CarbonInterface $date): Builder
    {
        return $query->whereBetween('reserved_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()]);
    }

    public function endsAt(): CarbonInterface
    {
        return $this->reserved_at->copy()->addMinutes($this->duration_minutes);
    }

    public function isBooked(): bool
    {
        return $this->status === ReservationStatus::Booked;
    }

    /** Booked and arrival time has passed by more than $grace minutes. */
    public function isLate(int $grace = 15): bool
    {
        return $this->isBooked() && $this->reserved_at->copy()->addMinutes($grace)->isPast();
    }
}
