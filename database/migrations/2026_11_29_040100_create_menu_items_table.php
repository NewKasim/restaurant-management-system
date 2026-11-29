<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_category_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('description', 500)->nullable();
            $table->decimal('price', 10, 2);
            $table->enum('food_type', ['veg', 'non_veg', 'egg'])->default('veg');
            $table->boolean('is_available')->default(true);
            $table->string('image_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes(); // keep history for old orders/bills

            $table->unique(['menu_category_id', 'name']);
            $table->index(['is_available', 'food_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
