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
        Schema::table('counseling_records', function (Blueprint $table): void {
            $table->json('documentation_photos')->nullable()->after('assistant_psychologist_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('counseling_records', function (Blueprint $table): void {
            $table->dropColumn('documentation_photos');
        });
    }
};
