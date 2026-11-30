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
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'nip')) {
                    $table->string('nip', 50)->nullable()->after('name');
                }
                $table->string('email')->nullable()->change();
            });

            $defaultNipByEmail = [
                'superadmin@bk.sch.id' => '198001012005011001',
                'psikologi@bk.sch.id' => '198204122008012002',
                'staff@bk.sch.id' => '198706152010011003',
                'atasan@bk.sch.id' => '197503202000011004',
            ];

            $users = DB::table('users')->orderBy('id')->get();
            foreach ($users as $user) {
                $nip = $user->nip;
                if (empty($nip)) {
                    $nip = $defaultNipByEmail[$user->email] ?? ('19900101'.str_pad((string) $user->id, 10, '0', STR_PAD_LEFT));
                    DB::table('users')->where('id', $user->id)->update(['nip' => $nip]);
                }

                if ($user->role === 'atasan' && $user->name === 'Drs. H. Mulyono, M.M. (Kepala Sekolah)') {
                    DB::table('users')->where('id', $user->id)->update(['name' => 'Drs. H. Mulyono, M.M.']);
                }
            }

            Schema::table('users', function (Blueprint $table): void {
                $table->unique('nip');
            });
        }

        if (Schema::hasTable('psychologists') && Schema::hasColumn('psychologists', 'status')) {
            DB::table('psychologists')->update(['status' => 'Psikolog']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'nip')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropUnique(['nip']);
                $table->dropColumn('nip');
            });
        }
    }
};
