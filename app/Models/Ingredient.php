<?php

namespace App\Models;

use App\Enums\StockUnit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'unit', 'current_stock', 'min_stock', 'cost_per_unit', 'supplier', 'is_active'])]
class Ingredient extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'unit' => StockUnit::class,
            'current_stock' => 'decimal:3',
            'min_stock' => 'decimal:3',
            'cost_per_unit' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function menuItems(): BelongsToMany
    {
        return $this->belongsToMany(MenuItem::class, 'menu_item_ingredient')->withPivot('quantity')->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** At or below reorder level. */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->active()->whereColumn('current_stock', '<=', 'min_stock');
    }

    public function isOut(): bool
    {
        return (float) $this->current_stock <= 0;
    }

    public function isLow(): bool
    {
        return (float) $this->current_stock <= (float) $this->min_stock;
    }

    public function stockStatus(): string
    {
        return $this->isOut() ? 'out' : ($this->isLow() ? 'low' : 'ok');
    }

    /** "2.5 kg", "12 pcs" */
    public function format(float|string|null $qty): string
    {
        $q = (float) $qty;
        $text = floor($q) == $q ? number_format($q, 0, '.', '') : rtrim(rtrim(number_format($q, 3, '.', ''), '0'), '.');

        return $text.' '.$this->unit->value;
    }

    public function stockValue(): float
    {
        return round(max(0, (float) $this->current_stock) * (float) $this->cost_per_unit, 2);
    }
}
