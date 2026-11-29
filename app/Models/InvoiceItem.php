<?php

namespace App\Models;

use App\Enums\FoodType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['invoice_id', 'order_item_id', 'item_name', 'food_type', 'quantity', 'unit_price', 'line_total'])]
class InvoiceItem extends Model
{
    protected function casts(): array
    {
        return [
            'food_type' => FoodType::class,
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** "2" for whole numbers, "0.333" for split shares. */
    public function displayQuantity(): string
    {
        $q = (float) $this->quantity;

        return floor($q) == $q ? (string) (int) $q : rtrim(rtrim(number_format($q, 3), '0'), '.');
    }
}
