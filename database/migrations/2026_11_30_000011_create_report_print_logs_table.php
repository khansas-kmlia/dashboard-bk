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
        Schema::create('report_print_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('counseling_record_id')->constrained('counseling_records')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('print_year');
            $table->unsignedTinyInteger('print_month');
            $table->unsignedInteger('monthly_sequence');
            $table->string('letter_number', 100);
            $table->timestamp('printed_at');
            $table->timestamps();

            $table->index(['print_year', 'print_month', 'monthly_sequence'], 'report_print_logs_ym_seq_idx');
            $table->unique(['print_year', 'print_month', 'monthly_sequence'], 'report_print_logs_ym_seq_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_print_logs');
    }
};
