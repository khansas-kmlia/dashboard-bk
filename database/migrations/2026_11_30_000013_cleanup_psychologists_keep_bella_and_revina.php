<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('psychologists')) {
            return;
        }

        // Remove all psychologists except Bella and Revina
        DB::table('psychologists')
            ->whereRaw("LOWER(name) NOT LIKE '%bella%' AND LOWER(name) NOT LIKE '%revina%'")
            ->delete();

        $hasBella = DB::table('psychologists')->whereRaw("LOWER(name) LIKE '%bella%'")->exists();
        if (! $hasBella) {
            DB::table('psychologists')->insert([
                'name' => 'Bella Kissela, M. Psi., Psikolog.',
                'status' => 'Psikolog',
                'description' => 'Psikolog',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $hasRevina = DB::table('psychologists')->whereRaw("LOWER(name) LIKE '%revina%'")->exists();
        if (! $hasRevina) {
            DB::table('psychologists')->insert([
                'name' => 'Revina Mariska, M.Psi., Psikolog.',
                'status' => 'Psikolog',
                'description' => 'Psikolog',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Normalize status and description to 'Psikolog' for all records
        $updatePayload = ['description' => 'Psikolog'];
        if (Schema::hasColumn('psychologists', 'status')) {
            $updatePayload['status'] = 'Psikolog';
        }
        DB::table('psychologists')->update($updatePayload);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data cleanup migration cannot restore deleted legacy rows automatically.
    }
};
