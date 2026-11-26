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
        Schema::create('assistant_psychologists', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::table('counseling_records', function (Blueprint $table): void {
            $table->string('assistant_psychologist_name', 150)->nullable()->after('counselor_name');
            $table->text('counseling_result')->nullable()->after('problem_description');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('counseling_records', function (Blueprint $table): void {
            $table->dropColumn(['assistant_psychologist_name', 'counseling_result']);
        });

        Schema::dropIfExists('assistant_psychologists');
    }
};
