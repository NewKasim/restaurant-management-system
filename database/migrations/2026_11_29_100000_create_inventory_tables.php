<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Raw materials
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('unit', 10);                                // kg, g, l, ml, pcs, dozen, packet
            $table->decimal('current_stock', 12, 3)->default(0);       // can go negative if kitchen cooks without entry
            $table->decimal('min_stock', 12, 3)->default(0);           // reorder level -> low stock alert
            $table->decimal('cost_per_unit', 10, 2)->nullable();       // last purchase rate
            $table->string('supplier', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'current_stock']);
        });

        // Stock ledger: every change of stock is one row
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->string('type', 15);                                // purchase | usage | consumption | wastage | adjustment
            $table->decimal('quantity', 12, 3);                        // signed: + in, - out
            $table->decimal('balance_after', 12, 3);
            $table->decimal('unit_cost', 10, 2)->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete(); // auto consumption source
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['ingredient_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });

        // Recipe (bill of materials): how much of each ingredient one serving uses
        Schema::create('menu_item_ingredient', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity', 10, 3);                        // per 1 serving, in ingredient unit
            $table->timestamps();

            $table->unique(['menu_item_id', 'ingredient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_item_ingredient');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('ingredients');
    }
};
