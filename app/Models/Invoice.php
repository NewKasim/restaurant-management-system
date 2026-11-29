<?php

namespace App\Models;

use App\Enums\DiscountType;
use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'invoice_number', 'financial_year', 'sequence', 'order_id', 'split_no', 'split_count', 'status',
    'seller', 'customer_name', 'customer_phone', 'customer_id', 'loyalty_points_redeemed', 'loyalty_discount', 'customer_gstin',
    'subtotal', 'discount_type', 'discount_value', 'discount_amount',
    'service_charge_rate', 'service_charge_amount', 'taxable_amount',
    'cgst_rate', 'cgst_amount', 'sgst_rate', 'sgst_amount', 'round_off', 'grand_total',
    'created_by', 'voided_at', 'voided_by', 'void_reason', 'paid_amount', 'paid_at',
    'whatsapp_shared_at', 'whatsapp_shared_to',
])]
class Invoice extends Model
{
    /** SAC code for restaurant services (GST). */
    public const SAC_CODE = '996331';

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'discount_type' => DiscountType::class,
            'seller' => 'array',
            'subtotal' => 'decimal:2',
            'discount_value' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'loyalty_points_redeemed' => 'integer',
            'loyalty_discount' => 'decimal:2',
            'service_charge_rate' => 'decimal:2',
            'service_charge_amount' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'cgst_rate' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_rate' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'round_off' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'voided_at' => 'datetime',
            'paid_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'whatsapp_shared_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function validPayments(): HasMany
    {
        return $this->payments()->whereNull('voided_at');
    }

    public function balance(): float
    {
        return round((float) $this->grand_total - (float) $this->paid_amount, 2);
    }

    public function isPayable(): bool
    {
        return in_array($this->status, [InvoiceStatus::Unpaid, InvoiceStatus::Partial], true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', InvoiceStatus::Void);
    }

    public function isVoid(): bool
    {
        return $this->status === InvoiceStatus::Void;
    }

    public function totalTax(): float
    {
        return (float) $this->cgst_amount + (float) $this->sgst_amount;
    }

    /** File name safe version of the invoice number. */
    public function fileName(): string
    {
        return str_replace('/', '-', $this->invoice_number).'.pdf';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
