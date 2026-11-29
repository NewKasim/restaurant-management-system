<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'phone', 'email', 'birthday', 'anniversary', 'address', 'notes', 'loyalty_points'])]
class Customer extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'birthday' => 'date',
            'anniversary' => 'date',
            'loyalty_points' => 'integer',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function loyaltyTransactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }

    /**
     * Adds visits (completed orders), total_spent (paid bills) and last_visit_at.
     */
    public function scopeWithStats(Builder $query): Builder
    {
        return $query
            ->withCount(['orders as visits' => fn ($q) => $q->where('status', OrderStatus::Completed)])
            ->withSum(['invoices as total_spent' => fn ($q) => $q->where('status', InvoiceStatus::Paid)], 'grand_total')
            ->withMax(['orders as last_visit_at' => fn ($q) => $q->where('status', OrderStatus::Completed)], 'created_at');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, fn ($q) => $q->where(fn ($q) => $q
            ->where('name', 'like', "%{$term}%")
            ->orWhere('phone', 'like', "%{$term}%")
            ->orWhere('email', 'like', "%{$term}%")));
    }

    /** Birthday or anniversary within the next N days (ignores year). */
    public function upcomingOccasion(int $days = 7): ?string
    {
        foreach (['birthday' => 'Birthday', 'anniversary' => 'Anniversary'] as $field => $label) {
            if (! $this->{$field}) {
                continue;
            }
            $next = $this->{$field}->copy()->year(today()->year);
            if ($next->lt(today())) {
                $next->addYear();
            }
            $diff = (int) today()->diffInDays($next);
            if ($diff <= $days) {
                return $diff === 0 ? "{$label} today" : "{$label} in {$diff} day".($diff > 1 ? 's' : '');
            }
        }

        return null;
    }
}
