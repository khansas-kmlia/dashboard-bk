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
        if (Schema::hasTable('psychologists') && ! Schema::hasColumn('psychologists', 'status')) {
            Schema::table('psychologists', function (Blueprint $table): void {
                $table->string('status', 50)->default('Psikolog')->after('name');
            });
        }

        if (Schema::hasTable('assistant_psychologists')) {
            $assistants = DB::table('assistant_psychologists')->orderBy('id')->get();
            foreach ($assistants as $assistant) {
                $exists = DB::table('psychologists')->where('name', $assistant->name)->exists();
                if (! $exists) {
                    DB::table('psychologists')->insert([
                        'name' => $assistant->name,
                        'status' => 'Asisten Psikolog',
                        'description' => $assistant->description,
                        'created_at' => $assistant->created_at ?? now(),
                        'updated_at' => $assistant->updated_at ?? now(),
                    ]);
                }
            }

            Schema::dropIfExists('assistant_psychologists');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('assistant_psychologists')) {
            Schema::create('assistant_psychologists', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150)->unique();
                $table->string('description')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('psychologists') && Schema::hasColumn('psychologists', 'status')) {
            $assistants = DB::table('psychologists')->where('status', 'Asisten Psikolog')->get();
            foreach ($assistants as $assistant) {
                DB::table('assistant_psychologists')->updateOrInsert(
                    ['name' => $assistant->name],
                    [
                        'description' => $assistant->description,
                        'created_at' => $assistant->created_at ?? now(),
                        'updated_at' => $assistant->updated_at ?? now(),
                    ]
                );
            }

            DB::table('psychologists')->where('status', 'Asisten Psikolog')->delete();

            Schema::table('psychologists', function (Blueprint $table): void {
                $table->dropColumn('status');
            });
        }
    }
};
