<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('case_statuses', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('color', 30)->default('sky');
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('psychologists', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        if (Schema::hasTable('counseling_records')) {
            DB::table('counseling_records')
                ->where('status', 'Terbuka')
                ->update(['status' => 'Dalam Pemantauan']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('psychologists');
        Schema::dropIfExists('case_statuses');
    }
};
