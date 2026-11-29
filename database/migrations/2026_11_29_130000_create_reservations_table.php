<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('reservation_number', 20)->unique();  // RSV-261129-01
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 100);
            $table->string('customer_phone', 10);
            $table->unsignedSmallInteger('guests');
            $table->dateTime('reserved_at');                       // arrival time
            $table->unsignedSmallInteger('duration_minutes');      // table blocked till reserved_at + duration
            $table->foreignId('restaurant_table_id')->nullable()->constrained()->nullOnDelete(); // can be assigned later
            $table->string('status', 20)->default('booked');       // booked, seated, cancelled, no_show
            $table->string('occasion', 20)->nullable();            // birthday, anniversary, business, other
            $table->string('notes')->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('seated_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['reserved_at', 'status']);
            $table->index(['restaurant_table_id', 'status', 'reserved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
