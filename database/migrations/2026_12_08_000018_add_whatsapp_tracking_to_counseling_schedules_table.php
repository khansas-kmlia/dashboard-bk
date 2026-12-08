<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('counseling_schedules', function (Blueprint $table): void {
            $table->string('whatsapp_status', 30)->default('pending')->after('counselor_name');
            $table->timestamp('whatsapp_sent_at')->nullable()->after('whatsapp_status');
            $table->text('whatsapp_error')->nullable()->after('whatsapp_sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('counseling_schedules', function (Blueprint $table): void {
            $table->dropColumn(['whatsapp_status', 'whatsapp_sent_at', 'whatsapp_error']);
        });
    }
};
