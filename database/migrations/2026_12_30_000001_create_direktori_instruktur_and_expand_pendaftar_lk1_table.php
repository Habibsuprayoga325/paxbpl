<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('direktori_instruktur')) {
            Schema::create('direktori_instruktur', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kader_id')->nullable()->constrained('kader')->nullOnDelete();
                $table->string('nama', 150);
                $table->string('jabatan', 150)->default('Anggota Instruktur');
                $table->string('kelompok_bagan', 50)->default('anggota');
                $table->unsignedTinyInteger('level')->default(5);
                $table->unsignedSmallInteger('urutan')->default(50);
                $table->boolean('tampil_bagan')->default(false);
                $table->boolean('aktif')->default(true);
                $table->foreignId('foto_berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
                $table->string('foto_statis', 255)->nullable();
                $table->json('jenjang_training')->nullable();
                $table->json('sindikat')->nullable();
                $table->timestamps();

                $table->index(['aktif', 'urutan']);
                $table->index(['tampil_bagan', 'kelompok_bagan']);
            });
        }

        if (Schema::hasTable('pendaftar_lk1')) {
            Schema::table('pendaftar_lk1', function (Blueprint $table) {
                if (! Schema::hasColumn('pendaftar_lk1', 'email')) {
                    $table->string('email', 120)->nullable()->after('hp');
                }
                if (! Schema::hasColumn('pendaftar_lk1', 'angkatan')) {
                    $table->unsignedSmallInteger('angkatan')->nullable()->after('semester');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('direktori_instruktur');

        if (Schema::hasTable('pendaftar_lk1')) {
            Schema::table('pendaftar_lk1', function (Blueprint $table) {
                if (Schema::hasColumn('pendaftar_lk1', 'email')) {
                    $table->dropColumn('email');
                }
                if (Schema::hasColumn('pendaftar_lk1', 'angkatan')) {
                    $table->dropColumn('angkatan');
                }
            });
        }
    }
};
