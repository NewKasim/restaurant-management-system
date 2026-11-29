<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_item_id')->constrained()->restrictOnDelete();
            $table->string('item_name', 150);                // snapshot: menu can change later
            $table->string('food_type', 10);                 // snapshot
            $table->decimal('unit_price', 10, 2);            // snapshot
            $table->unsignedSmallInteger('quantity');
            $table->decimal('line_total', 10, 2);
            $table->string('notes', 150)->nullable();        // e.g. "less spicy"
            $table->string('kot_status', 20)->default('pending'); // used by Kitchen screen (Step 6)
            $table->unsignedSmallInteger('batch')->default(1);    // each "add items" round = new KOT batch
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'batch']);
            $table->index('kot_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
