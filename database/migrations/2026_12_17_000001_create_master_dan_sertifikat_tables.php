<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_pelatihan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique(); // LK I, LK II, LK III, LKK, SC, LPP
            $table->string('nama');
            $table->string('keterangan')->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('materi', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 20); // follow_up, upgrading
            $table->string('nama');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['kategori', 'nama']);
        });

        Schema::create('kader_spesialisasi', function (Blueprint $table) {
            $table->foreignId('kader_id')->constrained('kader')->cascadeOnDelete();
            $table->foreignId('materi_id')->constrained('materi')->cascadeOnDelete();
            $table->primary(['kader_id', 'materi_id']);
        });

        Schema::create('sertifikat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kader_id')->constrained('kader')->cascadeOnDelete();
            $table->string('jenjang', 20); // LK I, LK II, LK III, LKK, SC, LPP
            $table->string('jenis_lpp')->nullable();
            $table->string('pelaksana'); // Kom. ..., Badko ..., Cab. ...
            $table->unsignedSmallInteger('tahun');
            $table->string('status', 20)->default('sertifikat'); // sk_kelulusan, sertifikat
            $table->foreignId('berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->string('sumber', 30)->default('input_admin_pa'); // input_admin_pa, alur_lk1
            $table->timestamps();

            $table->index(['kader_id', 'jenjang']);
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('pesan');
            $table->string('tautan')->nullable();
            $table->timestamp('dibaca_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'dibaca_at']);
        });

        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('username', 60)->default('tamu');
            $table->string('nama')->default('Pengunjung');
            $table->string('role', 30)->default('tamu')->index();
            $table->foreignId('komisariat_id')->nullable()->constrained('komisariat')->nullOnDelete();
            $table->string('aksi');
            $table->text('detail')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('profil_bidang', function (Blueprint $table) {
            $table->string('bidang', 10)->primary(); // pa, bpl
            $table->string('periode', 40);
            $table->text('profil');
            $table->timestamps();
        });

        Schema::create('pengurus', function (Blueprint $table) {
            $table->id();
            $table->string('bidang', 10)->index(); // pa, bpl
            $table->string('jabatan');
            $table->foreignId('kader_id')->nullable()->constrained('kader')->nullOnDelete();
            $table->string('nama')->nullable();
            $table->foreignId('foto_berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->string('kunci', 80)->primary();
            $table->json('nilai');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('pengurus');
        Schema::dropIfExists('profil_bidang');
        Schema::dropIfExists('log_aktivitas');
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('sertifikat');
        Schema::dropIfExists('kader_spesialisasi');
        Schema::dropIfExists('materi');
        Schema::dropIfExists('jenis_pelatihan');
    }
};
