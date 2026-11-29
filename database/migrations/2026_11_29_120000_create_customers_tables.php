<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('phone', 10)->unique();        // 10 digit Indian mobile = customer identity
            $table->string('email', 150)->nullable();
            $table->date('birthday')->nullable();
            $table->date('anniversary')->nullable();
            $table->string('address')->nullable();
            $table->string('notes')->nullable();          // e.g. "Jain food", "likes window table"
            $table->integer('loyalty_points')->default(0); // current balance (= sum of loyalty_transactions)
            $table->timestamps();
        });

        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);                   // earn, redeem, reverse, adjust
            $table->integer('points');                    // signed
            $table->integer('balance_after');
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['invoice_id', 'type']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('customer_phone')->constrained()->nullOnDelete();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('customer_gstin')->constrained()->nullOnDelete();
            $table->unsignedInteger('loyalty_points_redeemed')->default(0)->after('discount_amount');
            $table->decimal('loyalty_discount', 10, 2)->default(0)->after('loyalty_points_redeemed');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropColumn(['loyalty_points_redeemed', 'loyalty_discount']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        });
        Schema::dropIfExists('loyalty_transactions');
        Schema::dropIfExists('customers');
    }
};
