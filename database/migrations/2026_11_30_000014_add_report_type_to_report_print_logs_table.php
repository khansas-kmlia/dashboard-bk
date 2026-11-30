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
        if (! Schema::hasTable('report_print_logs')) {
            return;
        }

        Schema::table('report_print_logs', function (Blueprint $table): void {
            $table->dropUnique('report_print_logs_ym_seq_unique');
        });

        Schema::table('report_print_logs', function (Blueprint $table): void {
            $table->unsignedBigInteger('counseling_record_id')->nullable()->change();
            $table->string('report_type', 30)->default('case')->after('user_id');
            $table->string('period_label', 150)->nullable()->after('letter_number');

            $table->index(['print_year', 'print_month', 'report_type', 'monthly_sequence'], 'report_print_logs_ym_type_seq_idx');
            $table->unique(['print_year', 'print_month', 'report_type', 'monthly_sequence'], 'report_print_logs_ym_type_seq_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('report_print_logs')) {
            return;
        }

        Schema::table('report_print_logs', function (Blueprint $table): void {
            $table->dropUnique('report_print_logs_ym_type_seq_unique');
            $table->dropIndex('report_print_logs_ym_type_seq_idx');
            $table->dropColumn(['report_type', 'period_label']);
            $table->unique(['print_year', 'print_month', 'monthly_sequence'], 'report_print_logs_ym_seq_unique');
        });
    }
};
