<?php

namespace App\Models;

use App\Enums\TableStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['number', 'capacity', 'area', 'status', 'is_active', 'sort_order', 'status_changed_at'])]
class RestaurantTable extends Model
{
    use HasFactory;

    protected $attributes = [
        'status' => 'free',
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'status' => TableStatus::class,
            'is_active' => 'boolean',
            'capacity' => 'integer',
            'sort_order' => 'integer',
            'status_changed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (RestaurantTable $table) {
            if ($table->isDirty('status')) {
                $table->status_changed_at = now();
            }
        });
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** The running (open or billed) order on this table, if any. */
    public function openOrder(): HasOne
    {
        return $this->hasOne(Order::class)->whereIn('status', ['open', 'billed'])->latestOfMany();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('area')->orderBy('sort_order')->orderBy('number');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['area'] ?? null, fn ($q, $a) => $q->where('area', $a))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s));
    }

    public function isFree(): bool
    {
        return $this->status === TableStatus::Free;
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
