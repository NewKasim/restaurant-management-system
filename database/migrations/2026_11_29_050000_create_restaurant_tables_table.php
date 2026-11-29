<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();          // e.g. T1, G-4, VIP-1
            $table->unsignedTinyInteger('capacity');           // seats
            $table->string('area', 50)->nullable();            // e.g. AC Hall, Garden, Rooftop
            $table->enum('status', ['free', 'occupied', 'reserved'])->default('free');
            $table->boolean('is_active')->default(true);       // hide table without deleting
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_tables');
    }
};
