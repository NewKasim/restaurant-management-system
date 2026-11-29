<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('paid_amount', 10, 2)->default(0)->after('grand_total');
            $table->timestamp('paid_at')->nullable()->after('paid_amount');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->string('method', 10);                          // cash | upi | card
            $table->decimal('amount', 10, 2);                      // applied to the bill
            $table->decimal('tendered_amount', 10, 2)->nullable(); // cash given by customer
            $table->decimal('change_amount', 10, 2)->default(0);   // cash returned
            $table->string('reference', 50)->nullable();           // UPI UTR / card last 4 + approval code
            $table->string('notes', 255)->nullable();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->timestamps();

            $table->index(['method', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['paid_amount', 'paid_at']);
        });
    }
};
