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
        Schema::create('identities', function (Blueprint $table): void {
            $table->id();

            // Segmen 1: Data Diri
            $table->string('full_name')->index();
            $table->string('cover_name')->nullable()->index();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('gender', 20)->default('Laki-laki');
            $table->string('religion', 50)->nullable();
            $table->string('ethnicity', 100)->nullable();
            $table->text('address')->nullable();
            $table->string('whatsapp_number', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('prodi', 50)->nullable()->index();
            $table->string('tingkat', 50)->nullable()->index();

            // Segmen 2: Identitas Keluarga (Ayah)
            $table->string('father_name')->nullable();
            $table->unsignedTinyInteger('father_age')->nullable();
            $table->string('father_education', 50)->nullable();
            $table->string('father_religion', 50)->nullable();
            $table->string('father_ethnicity', 100)->nullable();
            $table->string('father_occupation', 150)->nullable();
            $table->unsignedTinyInteger('father_marriage_order')->nullable();
            $table->unsignedTinyInteger('father_children_count')->nullable();
            $table->text('father_address')->nullable();

            // Segmen 2: Identitas Keluarga (Ibu)
            $table->string('mother_name')->nullable();
            $table->unsignedTinyInteger('mother_age')->nullable();
            $table->string('mother_education', 50)->nullable();
            $table->string('mother_religion', 50)->nullable();
            $table->string('mother_ethnicity', 100)->nullable();
            $table->string('mother_occupation', 150)->nullable();
            $table->unsignedTinyInteger('mother_marriage_order')->nullable();
            $table->unsignedTinyInteger('mother_children_count')->nullable();
            $table->text('mother_address')->nullable();

            // Segmen 3: Keterangan Anak Ke & Urutan Saudara
            $table->unsignedTinyInteger('child_order')->nullable();
            $table->unsignedTinyInteger('total_siblings')->nullable();
            $table->json('siblings')->nullable();

            // Segmen 4: Riwayat Pendidikan
            $table->json('educations')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('identities');
    }
};

