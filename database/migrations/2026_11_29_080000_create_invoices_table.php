<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 16)->unique();     // INV/2627/0001 (GST: max 16 chars, FY-wise)
            $table->string('financial_year', 4);                // 2627 = FY 2026-27
            $table->unsignedInteger('sequence');                // running no. inside FY
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('split_no')->default(1);
            $table->unsignedTinyInteger('split_count')->default(1);
            $table->string('status', 10)->default('unpaid');    // unpaid | paid | void

            // Seller snapshot (settings can change later; old bills must not)
            $table->json('seller');

            $table->string('customer_name', 100)->nullable();
            $table->string('customer_phone', 15)->nullable();
            $table->string('customer_gstin', 15)->nullable();    // B2B bill

            $table->decimal('subtotal', 10, 2);                  // items total
            $table->string('discount_type', 10)->nullable();     // percent | flat
            $table->decimal('discount_value', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('service_charge_rate', 5, 2)->default(0);
            $table->decimal('service_charge_amount', 10, 2)->default(0);
            $table->decimal('taxable_amount', 10, 2);
            $table->decimal('cgst_rate', 5, 2);
            $table->decimal('cgst_amount', 10, 2);
            $table->decimal('sgst_rate', 5, 2);
            $table->decimal('sgst_amount', 10, 2);
            $table->decimal('round_off', 5, 2)->default(0);
            $table->decimal('grand_total', 10, 2);

            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->timestamps();

            $table->unique(['financial_year', 'sequence']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name', 150);
            $table->string('food_type', 10);
            $table->decimal('quantity', 8, 3);                   // fractional for equal split (e.g. 0.333)
            $table->decimal('unit_price', 10, 2);
            $table->decimal('line_total', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};
