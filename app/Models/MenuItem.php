<?php

namespace App\Models;

use App\Enums\FoodType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable(['menu_category_id', 'name', 'description', 'price', 'food_type', 'is_available', 'image_path', 'sort_order'])]
class MenuItem extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'food_type' => FoodType::class,
            'is_available' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    /** Recipe: ingredients used per serving. */
    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'menu_item_ingredient')->withPivot('quantity')->withTimestamps();
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    /**
     * Filter by search text, category, food type and availability (all optional).
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        // Columns are qualified because the list query joins menu_categories.
        return $query
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where($this->qualifyColumn('name'), 'like', "%{$s}%"))
            ->when($filters['category'] ?? null, fn ($q, $c) => $q->where($this->qualifyColumn('menu_category_id'), $c))
            ->when($filters['type'] ?? null, fn ($q, $t) => $q->where($this->qualifyColumn('food_type'), $t))
            ->when(isset($filters['available']) && $filters['available'] !== '', fn ($q) => $q->where($this->qualifyColumn('is_available'), (bool) $filters['available']));
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }
}
