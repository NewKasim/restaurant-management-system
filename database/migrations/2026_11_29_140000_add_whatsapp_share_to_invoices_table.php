<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->timestamp('whatsapp_shared_at')->nullable()->after('paid_at');
            $table->string('whatsapp_shared_to', 15)->nullable()->after('whatsapp_shared_at');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_shared_at', 'whatsapp_shared_to']);
        });
    }
};
