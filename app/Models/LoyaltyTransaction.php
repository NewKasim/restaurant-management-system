<?php

namespace App\Models;

use App\Enums\LoyaltyType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['customer_id', 'type', 'points', 'balance_after', 'invoice_id', 'notes', 'user_id'])]
class LoyaltyTransaction extends Model
{
    protected function casts(): array
    {
        return [
            'type' => LoyaltyType::class,
            'points' => 'integer',
            'balance_after' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
